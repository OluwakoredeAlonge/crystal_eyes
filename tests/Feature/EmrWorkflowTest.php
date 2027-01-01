<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmrWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function visit(string $status = 'waiting', ?User $doctor = null): Visit
    {
        $patient = Patient::create(['name' => 'Test Patient', 'dob' => '1980-01-01', 'sex' => 'F', 'phone' => '0800']);

        return Visit::create([
            'patient_id' => $patient->id, 'provider_id' => ($doctor ?? $this->staff('doctor'))->id,
            'visit_date' => today(), 'visit_time' => '09:00', 'type' => 'Routine eye exam', 'status' => $status,
            'priority' => 'routine', 'checked_in_at' => $status === 'scheduled' ? null : now(),
        ]);
    }

    private function triagePayload(array $over = []): array
    {
        return array_replace_recursive([
            'finish' => true, 'chiefComplaint' => 'Blurred vision', 'pain' => 1, 'priority' => 'routine', 'rapd' => 'none',
            'va' => ['OD' => ['scDist' => '6/18'], 'OS' => ['scDist' => '6/12']], 'iop' => ['OD' => '16', 'OS' => '17'],
        ], $over);
    }

    public function test_guests_cannot_reach_the_api_or_pages(): void
    {
        $this->getJson('/api/visits')->assertUnauthorized();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_public_registration_is_closed_once_the_clinic_has_users(): void
    {
        User::factory()->create();
        $this->get('/register')->assertRedirect(route('login'));
        $this->post('/register', ['name' => 'X', 'email' => 'x@y.test', 'password' => 'a-long-passphrase', 'password_confirmation' => 'a-long-passphrase'])->assertRedirect(route('login'));
        $this->assertSame(1, User::count());
    }

    public function test_login_lands_each_role_on_its_own_workspace(): void
    {
        $nurse = $this->staff('nurse');
        $this->post('/login', ['email' => $nurse->email, 'password' => 'password'])->assertRedirect('/nursing');
        auth()->logout();
        $doctor = $this->staff('doctor');
        $this->post('/login', ['email' => $doctor->email, 'password' => 'password'])->assertRedirect('/doctor');
    }

    public function test_page_access_is_limited_by_role(): void
    {
        $v = $this->visit();
        $this->actingAs($this->staff('doctor'))->get("/triage/{$v->id}")->assertForbidden();
        $this->actingAs($this->staff('nurse'))->get("/consult/{$v->id}")->assertForbidden();
        $this->actingAs($this->staff('nurse'))->get("/triage/{$v->id}")->assertOk();
        $this->actingAs($this->staff('doctor'))->get("/consult/{$v->id}")->assertOk();
    }

    public function test_front_desk_never_receives_clinical_notes(): void
    {
        $v = $this->visit();
        $this->actingAs($this->staff('nurse'))->putJson("/api/visits/{$v->id}/triage", $this->triagePayload())->assertOk();

        $this->actingAs($this->staff('frontdesk'))->getJson('/api/visits?date='.today()->toDateString())
            ->assertOk()->assertJsonMissingPath('data.0.triage')->assertJsonPath('data.0.patient.name', 'Test Patient');
        $this->actingAs($this->staff('nurse'))->getJson('/api/visits?date='.today()->toDateString())
            ->assertJsonPath('data.0.triage.chiefComplaint', 'Blurred vision');
    }

    public function test_triage_requires_check_in_and_both_eyes_to_finish(): void
    {
        $nurse = $this->staff('nurse');
        $scheduled = $this->visit('scheduled');
        $this->actingAs($nurse)->putJson("/api/visits/{$scheduled->id}/triage", $this->triagePayload())->assertStatus(422);

        $v = $this->visit('waiting');
        $this->actingAs($nurse)->putJson("/api/visits/{$v->id}/triage", $this->triagePayload(['va' => ['OS' => ['scDist' => null]]]))
            ->assertStatus(422)->assertJsonValidationErrors(['va.OS']);

        $this->actingAs($nurse)->putJson("/api/visits/{$v->id}/triage", $this->triagePayload(['finish' => false, 'chiefComplaint' => '']))->assertOk();
        $this->assertSame('triage', $v->refresh()->status);

        $this->actingAs($nurse)->putJson("/api/visits/{$v->id}/triage", $this->triagePayload())
            ->assertOk()->assertJsonPath('data.iop.OD', '16')->assertJsonPath('data.va.OD.scDist', '6/18');
        $this->assertSame('ready', $v->refresh()->status);
    }

    public function test_triage_rejects_implausible_values(): void
    {
        $v = $this->visit();
        $this->actingAs($this->staff('nurse'))->putJson("/api/visits/{$v->id}/triage", $this->triagePayload(['iop' => ['OD' => '400'], 'pain' => 11, 'vitals' => ['bp' => 'abc']]))
            ->assertStatus(422)->assertJsonValidationErrors(['iop.OD', 'pain', 'vitals.bp']);
    }

    public function test_doctors_cannot_write_triage_and_nurses_cannot_write_consultations(): void
    {
        $v = $this->visit('ready');
        $this->actingAs($this->staff('doctor'))->putJson("/api/visits/{$v->id}/triage", $this->triagePayload())->assertForbidden();
        $this->actingAs($this->staff('nurse'))->postJson("/api/visits/{$v->id}/consult/start")->assertForbidden();
    }

    public function test_full_consultation_lifecycle_and_signed_record_is_immutable(): void
    {
        $doctor = $this->staff('doctor');
        $v = $this->visit('ready', $doctor);

        $this->actingAs($doctor)->postJson("/api/visits/{$v->id}/consult/start")->assertOk();
        $this->assertSame('in-consult', $v->refresh()->status);

        $draft = ['hpi' => 'Gradual blur', 'diagnoses' => [['code' => 'H25.1', 'label' => 'Nuclear cataract', 'eye' => 'OU', 'primary' => true]],
            'meds' => [['drug' => 'Latanoprost 0.005%', 'eye' => 'OU', 'dose' => '1 drop', 'frequency' => 'Nocte', 'duration' => '3 months']],
            'orders' => [['kind' => 'investigation', 'name' => 'OCT macula', 'eye' => 'OU', 'urgent' => true]],
            'refraction' => ['OD' => ['sph' => '-1.50', 'axis' => '90']]];
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", $draft)
            ->assertOk()->assertJsonPath('data.hpi', 'Gradual blur')->assertJsonPath('data.diagnoses.0.code', 'H25.1')->assertJsonPath('data.meds.0.drug', 'Latanoprost 0.005%');

        // sign-off needs a diagnosis and follow-up
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", ['finish' => true, 'hpi' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['diagnoses', 'followUp']);
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", $draft + ['finish' => true, 'followUp' => '3 months'])
            ->assertOk()->assertJsonPath('data.followUp', '3 months');
        $this->assertSame('completed', $v->refresh()->status);
        $this->assertNotNull($v->consultation->signed_at);

        // immutable afterwards, including against late autosaves
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", ['hpi' => 'tampered'])->assertStatus(409);
        $this->assertSame('Gradual blur', $v->consultation->refresh()->hpi);
        $this->assertDatabaseHas('activity_logs', ['action' => 'consult.sign', 'subject_id' => $v->id]);
    }

    public function test_a_doctor_can_reopen_and_correct_a_signed_consultation_but_dispensed_drugs_stay_locked(): void
    {
        $doctor = $this->staff('doctor');
        $colleague = $this->staff('doctor');
        $v = $this->visit('ready', $doctor);
        $this->actingAs($doctor)->postJson("/api/visits/{$v->id}/consult/start")->assertOk();

        $dx = [['code' => 'H25.1', 'label' => 'Nuclear cataract', 'eye' => 'OU', 'primary' => true]];
        $drug = fn (string $name) => ['drug' => $name, 'eye' => 'OU', 'dose' => '1 drop', 'frequency' => 'BD', 'duration' => '7 days'];
        $signed = ['hpi' => 'Original', 'diagnoses' => $dx, 'meds' => [$drug('Timolol 0.5%')], 'finish' => true, 'followUp' => '1 month'];

        // an unsigned consultation cannot be "reopened", and only doctors can reopen
        $this->actingAs($doctor)->postJson("/api/visits/{$v->id}/consult/amend")->assertStatus(409);
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", $signed)->assertOk();
        $this->actingAs($this->staff('nurse'))->postJson("/api/visits/{$v->id}/consult/amend")->assertForbidden();

        // the drug was handed out before the doctor noticed the mistake
        $given = $v->consultation->medications()->first();
        $given->forceFill(['dispensed_at' => now()])->save();

        // any doctor may reopen it; the reason is optional, the signed version is kept
        $this->actingAs($colleague)->postJson("/api/visits/{$v->id}/consult/amend", ['reason' => 'Wrong eye on diagnosis'])
            ->assertOk()->assertJsonPath('data.signedAt', null)->assertJsonPath('data.amendments.0.reason', 'Wrong eye on diagnosis')
            ->assertJsonPath('data.meds.0.dispensed', true);
        $this->assertSame('in-consult', $v->refresh()->status);
        $this->assertDatabaseHas('consultation_amendments', ['consultation_id' => $v->consultation->id, 'user_id' => $colleague->id]);
        $this->assertSame('Original', $v->consultation->amendments()->first()->snapshot['hpi']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'consult.amend', 'subject_id' => $v->id]);

        // while it is a draft the pharmacy does not see it
        $this->assertNull($v->consultation->refresh()->signed_at);

        // correct it: the dispensed drug cannot be changed or dropped, the new drug is added
        $fix = ['hpi' => 'Corrected', 'diagnoses' => [['code' => 'H25.1', 'label' => 'Nuclear cataract', 'eye' => 'OD', 'primary' => true]],
            'meds' => [['id' => 'm'.$given->id] + $drug('TAMPERED'), $drug('Brimonidine 0.2%')], 'finish' => true, 'followUp' => '1 month'];
        $this->actingAs($colleague)->putJson("/api/visits/{$v->id}/consult", $fix)->assertOk();

        $meds = $v->consultation->refresh()->medications;
        $this->assertSame(['Timolol 0.5%', 'Brimonidine 0.2%'], $meds->pluck('drug')->all());
        $this->assertNotNull($meds[0]->dispensed_at);
        $this->assertNull($meds[1]->dispensed_at);
        $this->assertSame('Corrected', $v->consultation->hpi);
        $this->assertSame('OD', $v->consultation->diagnoses->first()->eye);
        $this->assertSame('completed', $v->refresh()->status);
        $this->assertNotNull($v->consultation->signed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'consult.resign', 'subject_id' => $v->id]);

        // signed again means locked again
        $this->actingAs($doctor)->putJson("/api/visits/{$v->id}/consult", ['hpi' => 'tampered'])->assertStatus(409);
    }

    public function test_cannot_start_consultation_before_triage_is_complete(): void
    {
        $v = $this->visit('waiting');
        $this->actingAs($this->staff('doctor'))->postJson("/api/visits/{$v->id}/consult/start")->assertStatus(409);
    }

    public function test_check_in_only_applies_to_todays_scheduled_visits(): void
    {
        $desk = $this->staff('frontdesk');
        $v = $this->visit('scheduled');
        $this->actingAs($desk)->postJson("/api/visits/{$v->id}/check-in")->assertOk()->assertJsonPath('data.status', 'waiting');
        $this->actingAs($desk)->postJson("/api/visits/{$v->id}/check-in")->assertStatus(409);

        $future = $this->visit('scheduled');
        $future->update(['visit_date' => today()->addDays(3)]);
        $this->actingAs($desk)->postJson("/api/visits/{$future->id}/check-in")->assertStatus(422);
    }

    public function test_register_patient_generates_mrn_and_validates_input(): void
    {
        $desk = $this->staff('frontdesk');
        $this->actingAs($desk)->postJson('/api/patients', ['name' => 'X'])->assertStatus(422)->assertJsonValidationErrors(['dob', 'sex', 'phone']);
        $res = $this->actingAs($desk)->postJson('/api/patients', ['name' => 'Ada Obi', 'dob' => '1990-02-02', 'sex' => 'F', 'phone' => '0801', 'allergies' => ['Penicillin'], 'systemic' => ['Hypertension']])
            ->assertCreated()->assertJsonPath('data.allergies.0', 'Penicillin');
        $this->assertMatchesRegularExpression('/^EYE-\d{6}$/', $res->json('data.mrn'));
    }

    public function test_patient_search_and_chart(): void
    {
        $v = $this->visit();
        $nurse = $this->staff('nurse');
        $this->actingAs($nurse)->getJson('/api/patients?q=Test&limit=5')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($nurse)->getJson('/api/patients?q=zzz&limit=5')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($nurse)->getJson("/api/patients/{$v->patient_id}/chart")->assertOk()->assertJsonPath('patient.name', 'Test Patient')->assertJsonCount(1, 'visits');
    }

    public function test_booking_validates_doctor_and_date(): void
    {
        $desk = $this->staff('frontdesk');
        $p = Patient::create(['name' => 'B', 'dob' => '1980-01-01', 'sex' => 'M', 'phone' => '1']);
        $nurse = $this->staff('nurse');
        $base = ['patientId' => $p->id, 'type' => 'Follow-up', 'priority' => 'routine', 'time' => '10:00'];
        $this->actingAs($desk)->postJson('/api/visits', $base + ['providerId' => $nurse->id])->assertStatus(422)->assertJsonValidationErrors(['providerId']);
        $doc = $this->staff('doctor');
        $this->actingAs($desk)->postJson('/api/visits', $base + ['providerId' => $doc->id, 'date' => today()->subDay()->toDateString()])->assertStatus(422)->assertJsonValidationErrors(['date']);
        $this->actingAs($desk)->postJson('/api/visits', $base + ['providerId' => $doc->id, 'date' => today()->addDay()->toDateString()])->assertCreated()->assertJsonPath('data.status', 'scheduled');
    }

    public function test_seeded_demo_data_loads_through_the_api(): void
    {
        $this->seed();
        $nurse = User::where('email', 'amaka@crystaleye.test')->first();
        $this->actingAs($nurse)->getJson('/api/dashboard')->assertOk()->assertJsonCount(8, 'visits')->assertJsonStructure(['today', 'visits', 'topDx']);
        $p1 = Patient::where('name', 'Chinedu Okafor')->first();
        $chart = $this->actingAs($nurse)->getJson("/api/patients/{$p1->id}/chart")->assertOk();
        $this->assertCount(5, $chart->json('visits'));
    }
}

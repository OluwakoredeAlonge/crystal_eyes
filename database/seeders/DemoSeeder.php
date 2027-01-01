<?php

namespace Database\Seeders;

use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Triage;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Local/demo data only. Accounts use the password "password" — never seed this in production. */
class DemoSeeder extends Seeder
{
    private array $users = [];

    public function run(): void
    {
        abort_if(app()->isProduction(), 1, 'DemoSeeder must not run in production.');

        foreach ([
            ['amaka@crystaleye.test', 'Nurse Amaka Obi', 'nurse', 'Senior Ophthalmic Nurse'],
            ['david@crystaleye.test', 'Nurse David Mensah', 'nurse', 'Triage Nurse'],
            ['ngozi@crystaleye.test', 'Dr. Ngozi Adeyemi', 'doctor', 'Consultant Ophthalmologist'],
            ['samuel@crystaleye.test', 'Dr. Samuel Okoro', 'doctor', 'Retina Specialist'],
            ['grace@crystaleye.test', 'Grace Bello', 'frontdesk', 'Front Desk / Records'],
        ] as [$email, $name, $role, $title]) {
            $this->users[$email] = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'role' => $role, 'title' => $title, 'password' => 'password', 'email_verified_at' => now(),
            ]);
        }

        // In the demo clinic Dr. Ngozi is the owner (in a real clinic the owner registers on first visit).
        $this->users['ngozi@crystaleye.test']->forceFill(['is_owner' => true, 'owner_slot' => 1])->save();

        $p = $this->patients();
        $nurse = $this->users['amaka@crystaleye.test'];
        $ngozi = $this->users['ngozi@crystaleye.test'];
        $samuel = $this->users['samuel@crystaleye.test'];

        // ---- history (drives the VA / IOP / CDR trend charts) ----
        $past = [
            [1, 540, '6/12', '6/9', 24, 26, 'Glaucoma review', [['H40.10', 'Primary open-angle glaucoma', 'OU']], '0.6'],
            [1, 360, '6/12', '6/12', 22, 24, 'Glaucoma review', [['H40.10', 'Primary open-angle glaucoma', 'OU']], '0.6'],
            [1, 180, '6/18', '6/12', 20, 22, 'Glaucoma review', [['H40.10', 'Primary open-angle glaucoma', 'OU']], '0.7'],
            [1, 60, '6/18', '6/12', 19, 21, 'Follow-up', [['H40.10', 'Primary open-angle glaucoma', 'OU'], ['H25.1', 'Age-related nuclear cataract', 'OU']], '0.7'],
            [3, 300, '6/24', '6/9', 14, 14, 'Follow-up', [['H53.0', 'Amblyopia', 'OD']], '0.3'],
            [3, 120, '6/18', '6/9', 15, 14, 'Follow-up', [['H53.0', 'Amblyopia', 'OD']], '0.3'],
            [6, 240, '6/9', '6/9', 15, 16, 'Diabetic screening', [['E11.32', 'Type 2 DM with moderate NPDR', 'OU']], '0.3'],
            [6, 90, '6/12', '6/9', 16, 15, 'Follow-up', [['E11.35', 'Type 2 DM with proliferative diabetic retinopathy', 'OD']], '0.3'],
            [8, 400, '6/18', '6/12', 17, 18, 'Glaucoma review', [['H40.10', 'Primary open-angle glaucoma', 'OU']], '0.5'],
            [8, 150, '6/18', '6/18', 16, 17, 'Glaucoma review', [['H40.10', 'Primary open-angle glaucoma', 'OU']], '0.5'],
        ];
        foreach ($past as [$pi, $ago, $vaOd, $vaOs, $iopOd, $iopOs, $type, $dx, $cdr]) {
            $when = Carbon::today()->subDays($ago);
            $visit = Visit::create(['patient_id' => $p[$pi]->id, 'provider_id' => $ngozi->id, 'visit_date' => $when, 'visit_time' => '10:00',
                'type' => $type, 'status' => 'completed', 'priority' => 'routine', 'checked_in_at' => $when->copy()->setTime(9, 30)]);
            Triage::create(['visit_id' => $visit->id, 'nurse_id' => $nurse->id, 'chief_complaint' => $type, 'priority' => 'routine',
                'va' => ['OD' => ['ccDist' => $vaOd], 'OS' => ['ccDist' => $vaOs]], 'iop_od' => $iopOd, 'iop_os' => $iopOs,
                'iop_method' => 'Goldmann applanation', 'completed_at' => $when]);
            $c = Consultation::create(['visit_id' => $visit->id, 'doctor_id' => $ngozi->id, 'fundus' => ['OD' => ['cdr' => $cdr], 'OS' => ['cdr' => $cdr]],
                'plan' => 'Continue current management. Review as scheduled.', 'follow_up' => '3 months', 'signed_at' => $when->copy()->setTime(10, 40)]);
            foreach ($dx as $i => [$code, $label, $eye]) {
                $c->diagnoses()->create(['code' => $code, 'label' => $label, 'eye' => $eye, 'is_primary' => $i === 0, 'position' => $i]);
            }
        }

        // ---- today's clinic ----
        $today = Carbon::today();
        $mk = fn (int $pi, string $time, string $type, string $status, $doc = null, string $prio = 'routine') => Visit::create([
            'patient_id' => $p[$pi]->id, 'provider_id' => ($doc ?? $ngozi)->id, 'visit_date' => $today, 'visit_time' => $time, 'type' => $type,
            'status' => $status, 'priority' => $prio, 'checked_in_at' => $status === 'scheduled' ? null : $today->copy()->setTimeFromTimeString($time),
        ]);

        $v1 = $mk(1, '08:30', 'Glaucoma review', 'ready');
        Triage::create(['visit_id' => $v1->id, 'nurse_id' => $nurse->id, 'chief_complaint' => 'Gradual blurring of vision in both eyes for 6 months; difficulty reading signs while driving.',
            'complaint_tags' => ['Blurred vision (distance)'], 'onset' => 'Gradual', 'duration' => '6 months', 'laterality' => 'OU', 'pain' => 0,
            'symptoms' => ['Halos around lights', 'Night vision difficulty'], 'priority' => 'routine', 'iop_method' => 'Goldmann applanation', 'iop_time' => '09:40',
            'iop_od' => 26, 'iop_os' => 23, 'notes' => 'Patient accompanied by son. Wears reading glasses only.', 'completed_at' => now(),
            'vitals' => ['bp' => '148/92', 'pulse' => '78', 'temp' => '36.6', 'spo2' => '98', 'rbs' => '9.8', 'weight' => '82'],
            'va' => ['OD' => ['scDist' => '6/36', 'ccDist' => '6/24', 'ph' => '6/18', 'nearSc' => 'N18', 'nearCc' => 'N12'], 'OS' => ['scDist' => '6/24', 'ccDist' => '6/18', 'ph' => '6/12', 'nearSc' => 'N14', 'nearCc' => 'N10']],
            'pupils' => ['OD' => ['size' => '3', 'reaction' => 'Brisk'], 'OS' => ['size' => '3', 'reaction' => 'Brisk']],
            'autoref' => ['OD' => ['sph' => '-1.50', 'cyl' => '-0.75', 'axis' => '90'], 'OS' => ['sph' => '-1.00', 'cyl' => '-0.50', 'axis' => '85']],
            'kerato' => ['OD' => ['k1' => '43.25', 'k2' => '44.00', 'axis' => '90'], 'OS' => ['k1' => '43.50', 'k2' => '44.00', 'axis' => '85']]]);

        $v2 = $mk(5, '09:15', 'Emergency', 'ready', $ngozi, 'urgent');
        Triage::create(['visit_id' => $v2->id, 'nurse_id' => $this->users['david@crystaleye.test']->id,
            'chief_complaint' => 'Sudden painful red right eye after metal grinding at work this morning. Feels like something is in the eye.',
            'complaint_tags' => ['Eye injury / trauma', 'Foreign body sensation', 'Red eye'], 'onset' => 'Sudden', 'duration' => '4 hours', 'laterality' => 'OD', 'pain' => 7,
            'symptoms' => ['Pain', 'Redness', 'Watering', 'Photophobia', 'Foreign body sensation'], 'red_flags' => ['Penetrating / sharp trauma'], 'priority' => 'urgent',
            'iop_method' => 'Non-contact (air puff)', 'iop_time' => '10:05', 'iop_od' => 12, 'iop_os' => 15, 'completed_at' => now(),
            'notes' => 'No safety goggles worn. Eye irrigated with saline on arrival. Tetanus status unknown.',
            'vitals' => ['bp' => '124/80', 'pulse' => '88', 'temp' => '36.8', 'spo2' => '99', 'rbs' => '', 'weight' => '74'],
            'va' => ['OD' => ['scDist' => '6/18', 'ph' => '6/12', 'nearSc' => 'N10'], 'OS' => ['scDist' => '6/6', 'nearSc' => 'N5']],
            'pupils' => ['OD' => ['size' => '3', 'reaction' => 'Sluggish'], 'OS' => ['size' => '3', 'reaction' => 'Brisk']]]);

        $mk(2, '09:45', 'Routine eye exam', 'triage');
        $mk(3, '10:15', 'Follow-up', 'waiting');
        $mk(4, '10:30', 'New patient', 'waiting');
        $mk(6, '11:00', 'Diabetic screening', 'scheduled', $samuel);
        $mk(7, '11:30', 'Refraction / glasses', 'scheduled');
        $mk(8, '12:00', 'Glaucoma review', 'scheduled');
    }

    /** @return array<int, Patient> keyed 1..8 */
    private function patients(): array
    {
        $rows = [
            1 => ['Chinedu Okafor', '1962-03-14', 'M', '0803 555 0101', '14 Marina Rd, Lagos', 'Retired teacher', 'Ada Okafor (wife)', 'NHIS', ['Sulfonamides'], ['Diabetes mellitus', 'Hypertension'], ['Glaucoma', 'Cataract'], ['Metformin 500 mg BD', 'Amlodipine 5 mg OD', 'Latanoprost 0.005% nocte OU'], ['Glaucoma', 'Diabetes'], true, false],
            2 => ['Fatima Bello', '1991-09-02', 'F', '0802 555 0102', '7 Unity Close, Abuja', 'Software developer', 'Musa Bello (brother)', 'Self-pay', [], [], ['Dry eye'], [], [], true, true],
            3 => ['Emeka Nwosu', '2012-06-21', 'M', '0805 555 0103', '3 Hill St, Enugu', 'Student', 'Ngozi Nwosu (mother)', 'HMO – AXA', ['Penicillin'], [], ['Amblyopia'], [], ['Squint'], true, false],
            4 => ['Halima Yusuf', '1954-12-01', 'F', '0806 555 0104', '22 Kano Rd, Kaduna', 'Trader', 'Yusuf Halima (son)', 'NHIS', [], ['Hypertension'], ['Cataract'], ['Lisinopril 10 mg OD'], ['Cataract'], true, false],
            5 => ['Tunde Bakare', '1985-01-30', 'M', '0809 555 0105', '9 Allen Ave, Ikeja', 'Welder', 'Bisi Bakare (wife)', 'Corporate – Dangote', [], [], [], [], [], false, false],
            6 => ['Ifeoma Eze', '1973-07-19', 'F', '0810 555 0106', '51 Station Rd, Onitsha', 'Nurse', 'Chike Eze (husband)', 'HMO – Hygeia', ['Latex'], ['Diabetes mellitus'], ['Intravitreal injection'], ['Insulin glargine 20 u nocte'], ['Diabetes'], true, false],
            7 => ['Samuel Adeleke', '1998-11-05', 'M', '0807 555 0107', '2 Ring Rd, Ibadan', 'Student', 'Tola Adeleke (mother)', 'Self-pay', [], [], [], [], [], false, true],
            8 => ['Blessing Udo', '1948-04-09', 'F', '0808 555 0108', '18 Aba Rd, Port Harcourt', 'Retired', 'Udo Jr. (son)', 'NHIS', ['Aspirin'], ['Hypertension', 'Cardiac disease'], ['Cataract surgery', 'Glaucoma'], ['Bisoprolol 2.5 mg OD', 'Timolol 0.5% BD OU'], ['Glaucoma'], true, false],
        ];
        $out = [];
        foreach ($rows as $k => [$name, $dob, $sex, $phone, $addr, $occ, $nok, $ins, $all, $sys, $ocu, $meds, $fam, $gl, $cl]) {
            $out[$k] = Patient::create(['name' => $name, 'dob' => $dob, 'sex' => $sex, 'phone' => $phone, 'address' => $addr, 'occupation' => $occ,
                'next_of_kin' => $nok, 'insurance' => $ins, 'allergies' => $all, 'systemic' => $sys, 'ocular_history' => $ocu, 'current_meds' => $meds,
                'family_history' => $fam, 'wears_glasses' => $gl, 'contact_lenses' => $cl]);
        }

        return $out;
    }
}

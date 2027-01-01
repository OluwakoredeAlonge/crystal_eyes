<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveConsultationRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Models\ConsultationAmendment;
use App\Models\Visit;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    /** Doctor calls the patient in: ready -> in-consult, creates the consultation record. */
    public function start(Request $request, Visit $visit): JsonResponse
    {
        abort_unless($visit->isStatus('ready', 'in-consult'), 409, 'Only patients who have completed triage can be called in.');

        $consult = DB::transaction(function () use ($visit, $request) {
            $consult = Consultation::firstOrCreate(['visit_id' => $visit->id], ['doctor_id' => $request->user()->id]);
            if ($visit->isStatus('ready')) {
                $visit->update(['status' => 'in-consult']);
                Audit::log('consult.start', $visit);
            }

            return $consult;
        });

        return (new ConsultationResource($consult->load(['doctor', 'diagnoses', 'medications', 'orders'])))->response()->setStatusCode(200);
    }

    /** Autosave (finish=false) or sign-off (finish=true). Signed consultations are immutable. */
    public function update(SaveConsultationRequest $request, Visit $visit): JsonResponse
    {
        $d = $request->validated();
        $finish = (bool) ($d['finish'] ?? false);

        $consult = DB::transaction(function () use ($visit, $d, $finish, $request) {
            $visit = Visit::lockForUpdate()->findOrFail($visit->id);
            $consult = Consultation::where('visit_id', $visit->id)->lockForUpdate()->first();
            abort_if(! $consult, 409, 'Call the patient in before saving a consultation.');
            abort_if($consult->isSigned(), 409, 'This consultation is signed and can no longer be changed.');
            abort_unless($visit->isStatus('in-consult'), 409, 'This visit is not in consultation.');

            $consult->fill([
                'doctor_id' => $request->user()->id,
                'hpi' => $d['hpi'] ?? null,
                'ros' => $d['ros'] ?? null,
                'slit' => $d['slit'] ?? null,
                'fundus' => $d['fundus'] ?? null,
                'drawings' => $d['drawings'] ?? null,
                'refraction' => $d['refraction'] ?? null,
                'cycloplegic' => $d['cycloplegic'] ?? false,
                'glasses_advice' => $d['glassesAdvice'] ?? null,
                'plan' => $d['plan'] ?? null,
                'counselling' => $d['counselling'] ?? null,
                'follow_up' => $d['followUp'] ?? null,
            ]);

            $consult->diagnoses()->delete();
            foreach (array_values($d['diagnoses'] ?? []) as $i => $x) {
                $consult->diagnoses()->create(['code' => $x['code'], 'label' => $x['label'], 'eye' => $x['eye'], 'is_primary' => (bool) ($x['primary'] ?? false), 'position' => $i]);
            }
            // Drugs already dispensed are part of a sale and stock movement: they stay exactly as given out, whatever the form sends.
            $dispensed = $consult->medications()->whereNotNull('dispensed_at')->pluck('id')->all();
            $consult->medications()->whereNull('dispensed_at')->delete();
            $next = $dispensed ? ((int) $consult->medications()->max('position')) + 1 : 0;
            foreach (array_values($d['meds'] ?? []) as $x) {
                if (preg_match('/^m(\d+)$/', (string) ($x['id'] ?? ''), $hit) && in_array((int) $hit[1], $dispensed, true)) {
                    continue;
                }
                $consult->medications()->create(['drug' => $x['drug'], 'eye' => $x['eye'], 'dose' => $x['dose'], 'frequency' => $x['frequency'], 'duration' => $x['duration'], 'notes' => $x['notes'] ?? null, 'position' => $next++]);
            }
            $consult->orders()->delete();
            foreach (array_values($d['orders'] ?? []) as $i => $x) {
                $consult->orders()->create(['kind' => $x['kind'], 'name' => $x['name'], 'eye' => $x['eye'] ?? null, 'urgent' => (bool) ($x['urgent'] ?? false), 'position' => $i]);
            }

            if ($finish) {
                $consult->signed_at = now();
                $visit->update(['status' => 'completed']);
                Audit::log($consult->amendments()->exists() ? 'consult.resign' : 'consult.sign', $visit);
            }
            $consult->save();

            return $consult;
        });

        return (new ConsultationResource($consult->load(['doctor', 'diagnoses', 'medications', 'orders'])))->response()->setStatusCode(200);
    }

    /**
     * A doctor reopens a signed consultation to correct it. The signed version is kept as a snapshot, the consultation goes back
     * to draft and the patient back to "in consultation" until it is signed again. Any doctor may do this; the reason is optional.
     */
    public function amend(Request $request, Visit $visit): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        $consult = DB::transaction(function () use ($visit, $data, $request) {
            $visit = Visit::lockForUpdate()->findOrFail($visit->id);
            $consult = Consultation::where('visit_id', $visit->id)->lockForUpdate()->first();
            abort_if(! $consult || ! $consult->isSigned(), 409, 'Only a signed consultation can be reopened.');

            $snapshot = (new ConsultationResource($consult->load(['doctor', 'diagnoses', 'medications', 'orders'])))->resolve();
            unset($snapshot['amendments']);

            ConsultationAmendment::create([
                'consultation_id' => $consult->id,
                'user_id' => $request->user()->id,
                'reason' => filled($data['reason'] ?? null) ? trim($data['reason']) : null,
                'originally_signed_at' => $consult->signed_at,
                'snapshot' => $snapshot,
            ]);

            $consult->forceFill(['signed_at' => null, 'doctor_id' => $request->user()->id])->save();
            $visit->update(['status' => 'in-consult']);
            Audit::log('consult.amend', $visit, array_filter(['reason' => $data['reason'] ?? null]));

            return $consult;
        });

        return (new ConsultationResource($consult->fresh(['doctor', 'diagnoses', 'medications', 'orders'])))->response()->setStatusCode(200);
    }
}

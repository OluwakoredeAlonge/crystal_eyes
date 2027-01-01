<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveConsultationRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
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
            $consult->medications()->delete();
            foreach (array_values($d['meds'] ?? []) as $i => $x) {
                $consult->medications()->create(['drug' => $x['drug'], 'eye' => $x['eye'], 'dose' => $x['dose'], 'frequency' => $x['frequency'], 'duration' => $x['duration'], 'notes' => $x['notes'] ?? null, 'position' => $i]);
            }
            $consult->orders()->delete();
            foreach (array_values($d['orders'] ?? []) as $i => $x) {
                $consult->orders()->create(['kind' => $x['kind'], 'name' => $x['name'], 'eye' => $x['eye'] ?? null, 'urgent' => (bool) ($x['urgent'] ?? false), 'position' => $i]);
            }

            if ($finish) {
                $consult->signed_at = now();
                $visit->update(['status' => 'completed']);
                Audit::log('consult.sign', $visit);
            }
            $consult->save();

            return $consult;
        });

        return (new ConsultationResource($consult->load(['doctor', 'diagnoses', 'medications', 'orders'])))->response()->setStatusCode(200);
    }
}

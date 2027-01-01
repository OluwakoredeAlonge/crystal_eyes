<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveTriageRequest;
use App\Http\Resources\TriageResource;
use App\Models\Triage;
use App\Models\Visit;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TriageController extends Controller
{
    public function update(SaveTriageRequest $request, Visit $visit): JsonResponse
    {
        $d = $request->validated();
        $finish = (bool) ($d['finish'] ?? false);

        return DB::transaction(function () use ($visit, $d, $finish, $request) {
            $visit = Visit::lockForUpdate()->findOrFail($visit->id);
            abort_if($visit->isStatus('scheduled'), 422, 'Check the patient in before triage.');
            abort_unless($visit->isStatus('waiting', 'triage', 'ready'), 409, 'This visit is already with the doctor or closed.');

            $existing = Triage::where('visit_id', $visit->id)->first();
            $triage = Triage::updateOrCreate(['visit_id' => $visit->id], [
                'nurse_id' => $request->user()->id,
                'chief_complaint' => $d['chiefComplaint'] ?? null,
                'complaint_tags' => $d['complaintTags'] ?? [],
                'onset' => $d['onset'] ?? null,
                'duration' => $d['duration'] ?? null,
                'laterality' => $d['laterality'] ?? null,
                'pain' => $d['pain'],
                'symptoms' => $d['symptoms'] ?? [],
                'red_flags' => $d['redFlags'] ?? [],
                'priority' => $d['priority'],
                'vitals' => $d['vitals'] ?? null,
                'va' => $d['va'] ?? null,
                'iop_od' => $d['iop']['OD'] ?? null,
                'iop_os' => $d['iop']['OS'] ?? null,
                'iop_method' => $d['iopMethod'] ?? null,
                'iop_time' => $d['iopTime'] ?? null,
                'pupils' => $d['pupils'] ?? null,
                'rapd' => $d['rapd'],
                'color_vision' => $d['colorVision'] ?? null,
                'eom' => $d['eom'] ?? null,
                'confrontation' => $d['confrontation'] ?? null,
                'autoref' => $d['autoref'] ?? null,
                'kerato' => $d['kerato'] ?? null,
                'amsler' => $d['amsler'] ?? null,
                'notes' => $d['notes'] ?? null,
                'completed_at' => $finish ? now() : ($visit->isStatus('ready') ? $existing?->completed_at : null),
            ]);

            $visit->priority = $d['priority'];
            if ($finish) {
                $visit->status = 'ready';
            } elseif ($visit->isStatus('waiting')) {
                $visit->status = 'triage';
            }
            $visit->save();

            Audit::log($finish ? 'triage.complete' : 'triage.save', $visit, ['priority' => $d['priority']]);

            return (new TriageResource($triage->load('nurse')))->response()->setStatusCode(200);
        });
    }
}

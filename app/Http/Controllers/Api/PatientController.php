<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientRequest;
use App\Http\Resources\PatientResource;
use App\Http\Resources\VisitResource;
use App\Models\Patient;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Patient::query()
            ->withMax(['visits as last_visit_date' => fn ($v) => $v->where('status', 'completed')], 'visit_date')
            ->when($q !== '', function ($b) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
                $b->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('mrn', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->orderBy('name');

        // Typeahead callers pass ?limit=; the patient list is paginated.
        if ($request->filled('limit')) {
            return PatientResource::collection($query->limit(min((int) $request->query('limit'), 20))->get());
        }

        return PatientResource::collection($query->paginate(25)->withQueryString());
    }

    public function store(PatientRequest $request): JsonResponse
    {
        $patient = Patient::create($request->attributesForModel());
        Audit::log('patient.create', $patient);

        return (new PatientResource($patient->refresh()))->response()->setStatusCode(201);
    }

    public function show(Patient $patient): PatientResource
    {
        return new PatientResource($patient);
    }

    public function update(PatientRequest $request, Patient $patient): PatientResource
    {
        $patient->update($request->attributesForModel());
        Audit::log('patient.update', $patient, ['fields' => array_keys($request->validated())]);

        return new PatientResource($patient);
    }

    /** Patient + every visit (with clinical data for nurses and doctors). */
    public function chart(Request $request, Patient $patient): JsonResponse
    {
        $with = ['provider'];
        if ($request->user()->canViewClinical()) {
            $with = array_merge($with, ['triage.nurse', 'consultation.doctor', 'consultation.diagnoses', 'consultation.medications', 'consultation.orders']);
        }
        $visits = $patient->visits()->with($with)->orderByDesc('visit_date')->orderByDesc('visit_time')->get();
        Audit::log('patient.view', $patient);

        return response()->json([
            'patient' => new PatientResource($patient),
            'visits' => VisitResource::collection($visits),
        ]);
    }
}

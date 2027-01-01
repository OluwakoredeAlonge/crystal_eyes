<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVisitRequest;
use App\Http\Resources\VisitResource;
use App\Models\Visit;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    /** Relations to eager load for the current user's role. */
    public static function relationsFor(Request $request, bool $full = false): array
    {
        $with = ['patient', 'provider'];
        if ($request->user()->canViewClinical()) {
            $with[] = 'triage.nurse';
            $with[] = $full ? 'consultation.doctor' : 'consultation';
            if ($full) {
                array_push($with, 'consultation.diagnoses', 'consultation.medications', 'consultation.orders');
            } else {
                $with[] = 'consultation.diagnoses';
            }
        }

        return $with;
    }

    public function index(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:'.implode(',', Visit::STATUSES)],
        ]);
        $query = Visit::query()->with(self::relationsFor($request))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')));

        if ($request->filled('date')) {
            // A single day is a working list (queue / schedule), not a paginated archive.
            return VisitResource::collection(
                $query->onDate($request->query('date'))->orderBy('visit_time')->limit(300)->get()
            );
        }

        return VisitResource::collection(
            $query->orderByDesc('visit_date')->orderByDesc('visit_time')->paginate(25)->withQueryString()
        );
    }

    public function store(StoreVisitRequest $request): JsonResponse
    {
        $d = $request->validated();
        $checkIn = (bool) ($d['checkIn'] ?? false);
        $date = $checkIn ? now()->toDateString() : ($d['date'] ?? now()->toDateString());

        $visit = Visit::create([
            'patient_id' => $d['patientId'],
            'provider_id' => $d['providerId'],
            'visit_date' => $date,
            'visit_time' => $d['time'],
            'type' => $d['type'],
            'priority' => $d['priority'],
            'status' => $checkIn ? 'waiting' : 'scheduled',
            'checked_in_at' => $checkIn ? now() : null,
        ]);
        Audit::log($checkIn ? 'visit.walk_in' : 'visit.book', $visit);

        return (new VisitResource($visit->load(['patient', 'provider'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, Visit $visit): JsonResponse
    {
        $visit->load(self::relationsFor($request, true));
        if ($request->user()->canViewClinical()) {
            Audit::log('visit.view', $visit);
        }
        $out = ['data' => new VisitResource($visit)];

        if ($request->boolean('history') && $request->user()->canViewClinical()) {
            $out['history'] = VisitResource::collection(
                Visit::with(self::relationsFor($request, true))
                    ->where('patient_id', $visit->patient_id)->where('id', '!=', $visit->id)->where('status', 'completed')
                    ->orderBy('visit_date')->orderBy('visit_time')->get()
            );
        }

        return response()->json($out);
    }

    public function checkIn(Request $request, Visit $visit): VisitResource
    {
        abort_unless($visit->isStatus('scheduled'), 409, 'Only scheduled visits can be checked in.');
        abort_unless($visit->visit_date->isToday(), 422, 'Only visits booked for today can be checked in.');
        $visit->update(['status' => 'waiting', 'checked_in_at' => now()]);
        Audit::log('visit.check_in', $visit);

        return new VisitResource($visit->load(self::relationsFor($request)));
    }

    public function noShow(Request $request, Visit $visit): VisitResource
    {
        abort_unless($visit->isStatus('scheduled'), 409, 'Only scheduled visits can be marked as no-show.');
        $visit->update(['status' => 'no-show']);
        Audit::log('visit.no_show', $visit);

        return new VisitResource($visit->load(self::relationsFor($request)));
    }
}

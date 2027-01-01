<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\Diagnosis;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $visits = Visit::with(VisitController::relationsFor($request))->onDate($today)->orderBy('visit_time')->limit(300)->get();

        $topDx = $request->user()->canViewClinical()
            ? Diagnosis::query()
                ->join('consultations', 'consultations.id', '=', 'diagnoses.consultation_id')
                ->whereNotNull('consultations.signed_at')
                ->selectRaw('diagnoses.label as label, count(*) as total')
                ->groupBy('diagnoses.label')->orderByDesc('total')->limit(6)->get()
                ->map(fn ($r) => [$r->label, (int) $r->total])
            : [];

        return response()->json([
            'today' => $today,
            'visits' => VisitResource::collection($visits),
            'topDx' => $topDx,
        ]);
    }
}

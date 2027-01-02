<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Item;
use App\Models\Sale;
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
            'shop' => $request->user()->isOwner() ? $this->shop() : null,
            'today' => $today,
            'visits' => VisitResource::collection($visits),
            'topDx' => $topDx,
        ]);
    }

    /** What the owner wants to know about the shop at a glance: takings, prescriptions waiting, stock running out. */
    private function shop(): array
    {
        $sales = Sale::whereDate('created_at', today());
        $items = Item::where('is_active', true)->get();

        return [
            'salesCount' => (clone $sales)->count(),
            'salesTotal' => (float) (clone $sales)->sum('total'),
            'currency' => config('inventory.currency', '₦'),
            'rxWaiting' => Consultation::whereNotNull('signed_at')->where('signed_at', '>=', now()->subDays(14))
                ->whereHas('medications', fn ($q) => $q->whereNull('dispensed_at'))->count(),
            'lowOrOut' => $items->filter(fn ($i) => $i->isLow() || $i->isOut())->count(),
        ];
    }
}

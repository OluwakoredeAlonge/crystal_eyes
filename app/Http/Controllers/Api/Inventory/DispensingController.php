<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Item;
use App\Models\MedicationOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where the clinic and the stock room meet: drugs a doctor prescribed and signed, waiting to be dispensed. Only the patient's
 * name, allergies and the prescribed drugs are exposed, never clinical notes. A prescription is only offered once the consultation
 * is signed, because until then the doctor can still change it.
 */
class DispensingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Consultation::query()->whereNotNull('signed_at')->where('signed_at', '>=', now()->subDays(14))
            ->whereHas('medications', fn ($q) => $q->whereNull('dispensed_at'))
            ->with(['visit.patient', 'doctor', 'medications', 'amendments'])->latest('signed_at');

        $items = Item::where('is_active', true)->where('is_dispensable', true)->get();

        if ($request->has('page')) {
            $page = $query->paginate(12)->withQueryString();

            return response()->json([
                'data' => $page->getCollection()->map(fn (Consultation $c) => $this->format($c, $items))->values(),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            ]);
        }

        return response()->json(['data' => $query->limit(60)->get()->map(fn (Consultation $c) => $this->format($c, $items))->values()]);
    }

    public function show(int $visitId): JsonResponse
    {
        $c = Consultation::where('visit_id', $visitId)->whereNotNull('signed_at')->with(['visit.patient', 'doctor', 'medications', 'amendments'])->firstOrFail();
        $items = Item::where('is_active', true)->where('is_dispensable', true)->get();

        return response()->json(['data' => $this->format($c, $items)]);
    }

    private function format(Consultation $c, $items): array
    {
        $patient = $c->visit->patient;

        return [
            'visitId' => $c->visit_id,
            'signedAt' => $c->signed_at->toIso8601String(),
            'amendedAt' => $c->amendments->first()?->created_at?->toIso8601String(),
            'doctor' => $c->doctor?->name,
            'patient' => ['id' => $patient->id, 'name' => $patient->name, 'mrn' => $patient->mrn, 'allergies' => $patient->allergies ?? []],
            'medications' => $c->medications->map(fn (MedicationOrder $m) => [
                'id' => $m->id, 'drug' => $m->drug, 'eye' => $m->eye, 'dose' => $m->dose, 'frequency' => $m->frequency, 'duration' => $m->duration,
                'notes' => $m->notes, 'dispensed' => $m->dispensed_at !== null,
                'matches' => $m->dispensed_at ? [] : $this->matches($m->drug, $items),
            ])->values(),
        ];
    }

    /** Stock items this drug could be dispensed from, with what can actually be sold (expired stock is not offered). */
    private function matches(string $drug, $items): array
    {
        return Item::matchingDrug($drug, $items)->take(5)
            ->map(fn (Item $i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit, 'price' => $i->price, 'stock' => $i->availableQuantity()])->values()->all();
    }
}

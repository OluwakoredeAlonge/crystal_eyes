<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tells a prescribing doctor whether the clinic can dispense a drug right now. It returns only a status word (no quantities,
 * prices or costs) so it needs no inventory permission. Expired stock does not count as available.
 */
class StockHintController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $d = $request->validate(['drugs' => ['required', 'array', 'max:60'], 'drugs.*' => ['string', 'max:160']]);
        $items = Item::where('is_active', true)->where('is_dispensable', true)->get();

        $hints = [];
        foreach (array_unique($d['drugs']) as $drug) {
            $matches = Item::matchingDrug($drug, $items);
            $hints[$drug] = match (true) {
                $matches->isEmpty() => 'not_stocked',
                $matches->contains(fn (Item $i) => $i->availableQuantity() > $i->lowThreshold()) => 'in_stock',
                $matches->contains(fn (Item $i) => $i->availableQuantity() > 0) => 'low',
                default => 'out',
            };
        }

        return response()->json(['hints' => $hints]);
    }
}

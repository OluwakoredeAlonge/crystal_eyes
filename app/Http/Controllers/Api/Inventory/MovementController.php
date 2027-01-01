<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\Request;

/** The stock ledger: every change to stock, who made it and why. */
class MovementController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'type' => ['nullable', 'in:'.implode(',', array_keys(StockMovement::TYPES))]]);

        $query = StockMovement::query()->with(['item', 'user'])
            ->when($request->filled('item_id'), fn ($q) => $q->where('item_id', (int) $request->query('item_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', (int) $request->query('user_id')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('item', fn ($i) => $i->where('name', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->query('from').' 00:00:00'))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->query('to').' 23:59:59'));

        $in = (clone $query)->where('quantity', '>', 0)->sum('quantity');
        $out = (clone $query)->where('quantity', '<', 0)->sum('quantity');
        $page = $query->orderByDesc('id')->paginate(50)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'at' => $m->created_at->toIso8601String(),
                'itemId' => $m->item_id,
                'item' => $m->item?->name,
                'unit' => $m->item?->unit,
                'type' => $m->type,
                'typeLabel' => StockMovement::TYPES[$m->type] ?? $m->type,
                'quantity' => $m->quantity,
                'balanceAfter' => $m->balance_after,
                'reason' => $m->reason,
                'reference' => $m->referenceLabel(),
                'by' => $m->user?->name,
                'note' => $m->note,
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'summary' => ['in' => round((float) $in, 2), 'out' => round(abs((float) $out), 2)],
            'types' => StockMovement::TYPES,
        ]);
    }
}

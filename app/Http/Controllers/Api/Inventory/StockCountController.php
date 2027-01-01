<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockCount;
use App\Models\StockMovement;
use App\Services\DailyStockReport;
use App\Services\StockLedger;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The daily stock count. One count per day: staff enter what is physically on the shelf, the system shows what it expected from the
 * ledger, and finalising applies every difference to stock as a "count" movement so the books match the shelf.
 */
class StockCountController extends Controller
{
    public function __construct(private StockLedger $ledger, private DailyStockReport $report) {}

    /** The day's report with any count entered so far. */
    public function show(Request $request): JsonResponse
    {
        $date = $request->filled('date') ? Carbon::parse($request->query('date')) : today();
        $count = StockCount::with('counter')->whereDate('count_date', $date)->first();
        $lines = $count?->lines()->get()->keyBy('item_id') ?? collect();

        $rows = $this->report->rows($date, $date, $request->query('category'), $request->query('q'))->map(function (array $r) use ($count, $lines) {
            $line = $lines->get($r['itemId']);

            return $r + [
                // Once finalised the expectation is frozen as it was at the moment of counting.
                'expected' => $line?->expected_quantity ?? $r['closing'],
                'counted' => $line?->counted_quantity,
                'variance' => $line?->variance,
            ];
        });

        return response()->json([
            'date' => $date->toDateString(),
            'isToday' => $date->isToday(),
            'count' => $count ? [
                'id' => $count->id, 'status' => $count->status, 'note' => $count->note, 'countedBy' => $count->counter?->name,
                'finalisedAt' => $count->finalised_at?->toIso8601String(),
            ] : null,
            'rows' => $rows,
            'totals' => [
                'items' => $rows->count(),
                'counted' => $rows->whereNotNull('counted')->count(),
                'variances' => $rows->filter(fn ($r) => $r['variance'] !== null && abs($r['variance']) > 0.001)->count(),
            ],
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $query = StockCount::with('counter')->withCount('lines')->orderByDesc('count_date');
        $page = $request->has('page') ? $query->paginate(8)->withQueryString() : null;
        $counts = $page ? $page->getCollection() : $query->limit(30)->get();

        return response()->json(($page ? ['meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]] : []) + ['data' => $counts->map(fn (StockCount $c) => [
            'id' => $c->id, 'date' => $c->count_date->toDateString(), 'status' => $c->status, 'countedBy' => $c->counter?->name,
            'lines' => $c->lines_count, 'variances' => $c->lines()->where('variance', '!=', 0)->count(),
            'netVariance' => round((float) $c->lines()->sum('variance'), 2),
        ])]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'lines.*.counted_quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:500'],
            'finalise' => ['boolean'],
        ]);

        $counted = collect($data['lines'])->filter(fn ($l) => isset($l['counted_quantity']) && $l['counted_quantity'] !== '');
        if (! empty($data['finalise']) && $counted->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'Count at least one item before finalising.']);
        }

        $result = DB::transaction(function () use ($request, $data, $counted) {
            $count = StockCount::firstOrCreate(['count_date' => today()->toDateString()], ['counted_by' => $request->user()->id, 'status' => 'draft']);
            $count = StockCount::whereKey($count->id)->lockForUpdate()->first();
            if ($count->isFinal()) {
                abort(409, "Today's stock count has already been finalised. Use a stock adjustment for anything found since.");
            }

            $count->update(['note' => $data['note'] ?? null, 'counted_by' => $request->user()->id]);
            $count->lines()->delete();
            foreach ($counted as $l) {
                $count->lines()->create(['item_id' => $l['item_id'], 'counted_quantity' => round((float) $l['counted_quantity'], 2)]);
            }

            $variances = 0;
            if (! empty($data['finalise'])) {
                foreach ($count->lines()->orderBy('item_id')->get() as $line) {
                    $item = Item::withTrashed()->whereKey($line->item_id)->lockForUpdate()->first();
                    $expected = $item->stock_quantity;
                    $variance = round($line->counted_quantity - $expected, 2);
                    if (abs($variance) > 0.001) {
                        $variances++;
                        $this->ledger->move($item, StockMovement::COUNT, $variance, 'Daily stock count', $count, null, $variance < 0 ? 'Shortage' : 'Surplus');
                    }
                    $line->update(['expected_quantity' => $expected, 'variance' => $variance]);
                }
                $count->update(['status' => 'final', 'finalised_at' => now()]);
                Audit::log('stock.count_finalised', $count, ['counted' => $counted->count(), 'variances' => $variances]);
            }

            return ['status' => $count->status, 'variances' => $variances];
        });

        return response()->json($result);
    }
}

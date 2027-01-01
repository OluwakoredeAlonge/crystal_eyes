<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How stock moved between two dates, item by item, worked out from the ledger:
 *   opening + received + returned - sold - written off + adjustments = closing.
 * The opening figure is the balance after the last movement before the range; closing is the balance after the last one inside it.
 */
class DailyStockReport
{
    public function rows(CarbonInterface $from, CarbonInterface $to, ?string $category = null, ?string $search = null): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        $opening = $this->balanceAt('<', $from);
        $closing = $this->balanceAt('<=', $to);

        $moved = StockMovement::query()->whereBetween('created_at', [$from, $to])
            ->select('item_id', 'type', DB::raw('SUM(quantity) as qty'))->groupBy('item_id', 'type')->get()->groupBy('item_id');

        $items = Item::withTrashed()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $moved->keys()))
            ->orderBy('name')->get();

        return $items->map(function (Item $item) use ($opening, $closing, $moved) {
            $by = ($moved->get($item->id) ?? collect())->pluck('qty', 'type');
            $open = (float) ($opening[$item->id] ?? 0);
            $row = [
                'itemId' => $item->id, 'code' => $item->code, 'name' => $item->name, 'category' => $item->category, 'unit' => $item->unit,
                'opening' => round($open, 2),
                'received' => round((float) ($by[StockMovement::RECEIPT] ?? 0) + (float) ($by[StockMovement::OPENING] ?? 0), 2),
                'sold' => round(-(float) ($by[StockMovement::SALE] ?? 0), 2),
                'returned' => round((float) ($by[StockMovement::RETURN] ?? 0), 2),
                'writtenOff' => round(-(float) ($by[StockMovement::WRITE_OFF] ?? 0), 2),
                'adjusted' => round((float) ($by[StockMovement::ADJUSTMENT] ?? 0) + (float) ($by[StockMovement::COUNT] ?? 0), 2),
                'closing' => round((float) ($closing[$item->id] ?? $open), 2),
                'unitCost' => $item->cost_price,
            ];

            return $row;
        })->values();
    }

    /** item_id => balance after its last movement at/before (or strictly before) the given moment. */
    private function balanceAt(string $operator, CarbonInterface $moment): array
    {
        $last = StockMovement::query()->where('created_at', $operator, $moment)->select('item_id', DB::raw('MAX(id) as last_id'))->groupBy('item_id');

        return StockMovement::query()->joinSub($last, 'last', fn ($j) => $j->on('stock_movements.id', '=', 'last.last_id'))
            ->pluck('stock_movements.balance_after', 'stock_movements.item_id')->map(fn ($v) => (float) $v)->all();
    }
}

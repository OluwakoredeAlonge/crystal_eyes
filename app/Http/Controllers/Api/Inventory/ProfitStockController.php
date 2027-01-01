<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Profit and the value of the shelf, built on each other: the same sales lines give the profit for a period and the
 * "sold / profit" columns of the stock valuation, and the valuation gives the stock figures shown beside the profit.
 *
 * How profit is worked out (the same way for every screen):
 *   revenue = what customers paid for the sales of the period (after sale discounts), less refunds on those sales
 *   cost    = what the goods that stayed sold cost when they were sold (the cost saved on each sale line)
 *   gross profit = revenue - cost, counted only on lines that have a cost price
 *   net profit   = gross profit - stock written off in the period (at cost)
 * Lines sold with no cost price are not guessed at: their revenue is shown separately and kept out of profit.
 */
class ProfitStockController extends Controller
{
    public const MAX_DAYS = 400;

    /** Profit for the period plus a summary of the shelf. */
    public function index(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $lines = $this->lines($from, $to);

        $costed = $lines->whereNotNull('cost');
        $revenue = round($costed->sum('revenue'), 2);
        $cost = round($costed->sum('cost'), 2);
        $gross = round($revenue - $cost, 2);
        $written = $this->writtenOff($from, $to);
        $net = round($gross - $written, 2);

        $group = function (Collection $rows, string $key) {
            return $rows->groupBy($key)->map(function (Collection $g) {
                $c = $g->whereNotNull('cost');
                $rev = round($c->sum('revenue'), 2);
                $cost = round($c->sum('cost'), 2);

                return [
                    'units' => round($g->sum('units'), 2), 'revenue' => round($g->sum('revenue'), 2), 'cost' => $cost, 'gross' => round($rev - $cost, 2),
                    'margin' => $rev > 0 ? round(($rev - $cost) / $rev * 100, 1) : null, 'uncosted' => round($g->whereNull('cost')->sum('revenue'), 2),
                ];
            });
        };

        $products = $group($lines, 'item_id')->map(function ($r, $id) use ($lines) {
            $first = $lines->firstWhere('item_id', $id);

            return $r + ['itemId' => (int) $id, 'name' => $first['name'], 'category' => $first['category'], 'stock' => (float) $first['stock']];
        })->sortByDesc('gross')->values();

        $categories = $group($lines, 'category')->map(fn ($r, $k) => $r + ['category' => $k])->sortByDesc('gross')->values();

        $days = $lines->groupBy('date')->map(function (Collection $g, $date) {
            $c = $g->whereNotNull('cost');

            return ['date' => $date, 'revenue' => round($g->sum('revenue'), 2), 'gross' => round($c->sum('revenue') - $c->sum('cost'), 2)];
        })->sortKeys()->values();

        return response()->json([
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'profit' => [
                'revenue' => $revenue, 'cost' => $cost, 'gross' => $gross, 'writtenOff' => $written, 'net' => $net,
                'margin' => $revenue > 0 ? round($gross / $revenue * 100, 1) : null,
                'netMargin' => $revenue > 0 ? round($net / $revenue * 100, 1) : null,
                'uncosted' => round($lines->whereNull('cost')->sum('revenue'), 2),
                'salesCount' => $lines->pluck('sale_id')->unique()->count(), 'unitsSold' => round($lines->sum('units'), 2),
                'allRevenue' => round($lines->sum('revenue'), 2),
            ],
            'days' => $days, 'products' => $products, 'categories' => $categories,
            'stock' => $this->shelf(),
        ]);
    }

    /** Every item on the shelf with what it is worth, and how it sold over the period. Paged, searchable, sortable. */
    public function valuation(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);
        $sold = $this->lines($from, $to)->groupBy('item_id')->map(function (Collection $g) {
            $c = $g->whereNotNull('cost');

            return ['units' => round($g->sum('units'), 2), 'profit' => round($c->sum('revenue') - $c->sum('cost'), 2)];
        });

        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $category = $request->query('category');
        $rows = Item::where('is_active', true)->with('liveBatches')->get()
            ->filter(fn (Item $i) => (! $category || $i->category === $category) && (! $q || str_contains(mb_strtolower($i->name.' '.$i->code), $q)))
            ->map(function (Item $i) use ($sold) {
                $qty = (float) $i->stock_quantity;

                return [
                    'id' => $i->id, 'code' => $i->code, 'name' => $i->name, 'category' => $i->category, 'unit' => $i->unit, 'quantity' => $qty,
                    'unitCost' => $i->cost_price === null ? null : (float) $i->cost_price, 'price' => (float) $i->price,
                    'costValue' => $i->cost_price === null ? null : round($qty * (float) $i->cost_price, 2), 'retailValue' => round($qty * (float) $i->price, 2),
                    'expired' => $i->expiredQuantity(), 'soldUnits' => $sold[$i->id]['units'] ?? 0, 'profit' => $sold[$i->id]['profit'] ?? 0,
                ];
            });

        $sort = in_array($request->query('sort'), ['name', 'quantity', 'costValue', 'retailValue', 'soldUnits', 'profit'], true) ? $request->query('sort') : 'costValue';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $rows = $rows->sortBy(fn ($r) => $sort === 'name' ? mb_strtolower($r['name']) : ($r[$sort] ?? -1), SORT_REGULAR, $dir === 'desc')->values();

        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));

        return response()->json([
            'data' => $rows->slice(($page - 1) * $perPage, $perPage)->values(),
            'meta' => ['current_page' => $page, 'last_page' => max(1, (int) ceil($rows->count() / $perPage)), 'total' => $rows->count()],
        ]);
    }

    private function period(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $to = $request->filled('to') ? Carbon::parse($request->query('to')) : today();
        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : $to->copy()->startOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        abort_if($from->diffInDays($to) > self::MAX_DAYS, 422, 'Please pick a period of about a year or less.');

        return [$from->startOfDay(), $to->endOfDay()];
    }

    /** One entry per sale line in the period: revenue after the sale's discount and any refund, units that stayed sold, and their cost. */
    private function lines(Carbon $from, Carbon $to): Collection
    {
        $refunds = DB::table('sale_returns')->select('sale_item_id', DB::raw('SUM(refund_amount) as refunded'))->groupBy('sale_item_id');

        return DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->join('items as i', 'i.id', '=', 'si.item_id')
            ->leftJoinSub($refunds, 'r', 'r.sale_item_id', '=', 'si.id')
            ->whereBetween('s.created_at', [$from, $to])
            ->select('si.item_id', 'si.item_name', 'i.category', 'i.stock_quantity', 'si.quantity', 'si.returned_quantity', 'si.unit_cost', 'si.total',
                's.id as sale_id', 's.subtotal', 's.total as sale_total', 's.created_at', DB::raw('COALESCE(r.refunded, 0) as refunded'))
            ->get()->map(function ($l) {
                $factor = (float) $l->subtotal > 0 ? (float) $l->sale_total / (float) $l->subtotal : 1.0;
                $units = (float) $l->quantity - (float) $l->returned_quantity;

                return [
                    'sale_id' => $l->sale_id, 'item_id' => $l->item_id, 'name' => $l->item_name, 'category' => $l->category, 'stock' => $l->stock_quantity,
                    'date' => substr((string) $l->created_at, 0, 10), 'units' => $units,
                    'revenue' => (float) $l->total * $factor - (float) $l->refunded,
                    'cost' => $l->unit_cost === null ? null : $units * (float) $l->unit_cost,
                ];
            });
    }

    private function writtenOff(Carbon $from, Carbon $to): float
    {
        return round((float) StockMovement::where('type', StockMovement::WRITE_OFF)->whereBetween('created_at', [$from, $to])
            ->sum(DB::raw('-quantity * COALESCE(unit_cost, 0)')), 2);
    }

    /** What is on the shelf today: totals, by category, and the items holding the most value. */
    private function shelf(): array
    {
        $items = Item::where('is_active', true)->with('liveBatches')->get();
        $cost = fn (Item $i) => $i->cost_price === null ? 0.0 : (float) $i->stock_quantity * (float) $i->cost_price;
        $retail = fn (Item $i) => (float) $i->stock_quantity * (float) $i->price;

        return [
            'items' => $items->count(), 'units' => round($items->sum('stock_quantity'), 2),
            'costValue' => round($items->sum($cost), 2), 'retailValue' => round($items->sum($retail), 2),
            'potentialProfit' => round($items->whereNotNull('cost_price')->sum($retail) - $items->sum($cost), 2),
            'noCost' => $items->whereNull('cost_price')->where('stock_quantity', '>', 0)->count(),
            'expiredValue' => round($items->sum(fn (Item $i) => $i->cost_price === null ? 0 : $i->expiredQuantity() * (float) $i->cost_price), 2),
            'low' => $items->filter->isLow()->count(), 'out' => $items->filter->isOut()->count(),
            'byCategory' => $items->groupBy('category')->map(fn (Collection $g, $k) => [
                'category' => $k, 'items' => $g->count(), 'units' => round($g->sum('stock_quantity'), 2), 'costValue' => round($g->sum($cost), 2), 'retailValue' => round($g->sum($retail), 2),
            ])->sortByDesc('costValue')->values(),
            'top' => $items->sortByDesc($cost)->take(10)->map(fn (Item $i) => [
                'id' => $i->id, 'name' => $i->name, 'quantity' => (float) $i->stock_quantity, 'unit' => $i->unit, 'costValue' => round($cost($i), 2), 'retailValue' => round($retail($i), 2),
            ])->values(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Services\DailyStockReport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The daily stock report: nothing is typed in. For a date range it shows, item by item, what the stock was at the start, what came in,
 * what went out and why, and what it is now, all worked out from the stock ledger.
 */
class DailyStockController extends Controller
{
    public const MAX_DAYS = 31;

    public function __construct(private DailyStockReport $report) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $to = $request->filled('to') ? Carbon::parse($request->query('to')) : today();
        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : $to->copy()->subDays(6);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            return response()->json(['message' => 'Please pick a range of '.self::MAX_DAYS.' days or fewer.', 'errors' => ['to' => ['Please pick a range of '.self::MAX_DAYS.' days or fewer.']]], 422);
        }

        $rows = $this->report->rows($from, $to, $request->query('category') ?: null, trim((string) $request->query('q', '')) ?: null);
        $sum = fn (string $k) => round($rows->sum($k), 2);

        return response()->json([
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'rows' => $rows->map(fn ($r) => collect($r)->except('unitCost'))->values(),
            'totals' => [
                'active' => $rows->filter(fn ($r) => $r['received'] || $r['sold'] || $r['returned'] || $r['writtenOff'] || $r['adjusted'])->count(),
                'opening' => $sum('opening'), 'received' => $sum('received'), 'sold' => $sum('sold'), 'returned' => $sum('returned'),
                'writtenOff' => $sum('writtenOff'), 'adjusted' => $sum('adjusted'), 'closing' => $sum('closing'),
            ],
        ]);
    }
}

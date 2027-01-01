<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockCount;
use App\Models\StockMovement;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The inventory landing page. Each block is included only if the person may see it. */
class OverviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $u = $request->user();
        $active = Item::where('is_active', true)->get();
        $out = [
            'stock' => [
                'items' => $active->count(), 'low' => $active->filter->isLow()->count(), 'out' => $active->filter->isOut()->count(),
                'expiring' => $active->filter->expiresSoon()->count(), 'retailValue' => round($active->sum(fn ($i) => $i->stock_quantity * $i->price), 2),
            ] + ($u->canSeeCosts() ? ['costValue' => round($active->sum(fn ($i) => $i->stock_quantity * ($i->cost_price ?? 0)), 2)] : []),
            'attention' => $active->filter(fn ($i) => $i->isOut() || $i->isLow())->sortBy('stock_quantity')->take(8)
                ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit, 'stock' => $i->availableQuantity(), 'threshold' => $i->lowThreshold(), 'out' => $i->isOut()])->values(),
            'expiring' => \App\Models\ItemBatch::with('item')->where('quantity', '>', 0)->whereNotNull('expiry_date')
                ->where('expiry_date', '<=', today()->addDays((int) config('inventory.expiry_warn_days'))->toDateString())
                ->whereHas('item', fn ($q) => $q->where('is_active', true))->orderBy('expiry_date')->limit(6)->get()
                ->map(fn ($b) => ['id' => $b->id, 'name' => $b->item->name, 'batch' => $b->batch_number, 'stock' => $b->quantity, 'expiry' => $b->expiry_date->toDateString(), 'expired' => $b->isExpired()])->values(),
        ];

        if ($u->hasAnyPermission(['view_sales_history', 'view_all_sales', 'make_sales'])) {
            $mine = Sale::query()->when(! $u->hasPermission('view_all_sales'), fn ($q) => $q->where('sold_by', $u->id))->whereDate('created_at', today());
            $out['today'] = ['sales' => (clone $mine)->count(), 'total' => round((float) (clone $mine)->sum('total'), 2), 'scope' => $u->hasPermission('view_all_sales') ? 'everybody' : 'you'];
        }
        if ($u->hasAnyPermission(['manage_orders', 'receive_stock'])) {
            $out['openOrders'] = PurchaseOrder::whereIn('status', [PurchaseOrder::ORDERED, PurchaseOrder::PARTIAL])->count();
        }
        if ($u->hasAnyPermission(['manage_vendors', 'record_vendor_payments'])) {
            $out['owed'] = round(Vendor::withSum('receipts', 'total_amount')->withSum('payments', 'amount')->get()
                ->sum(fn ($v) => (float) $v->receipts_sum_total_amount - (float) $v->payments_sum_amount), 2);
        }
        if ($u->hasAnyPermission(['count_stock', 'view_stock_movements'])) {
            $count = StockCount::whereDate('count_date', today())->first();
            $out['countToday'] = $count ? $count->status : 'not_started';
        }
        if ($u->hasPermission('view_stock_movements')) {
            $out['recent'] = StockMovement::with(['item', 'user'])->latest('id')->limit(8)->get()->map(fn ($m) => [
                'at' => $m->created_at->toIso8601String(), 'item' => $m->item?->name, 'typeLabel' => StockMovement::TYPES[$m->type] ?? $m->type,
                'quantity' => $m->quantity, 'by' => $m->user?->name,
            ]);
        }

        return response()->json($out);
    }
}

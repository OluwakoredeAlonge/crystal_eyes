<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Services\PurchasingService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Orders placed with vendors: raised as a draft, sent, then received in full or in parts. */
class PurchaseOrderController extends Controller
{
    public function __construct(private PurchasingService $purchasing) {}

    public function index(Request $request): JsonResponse
    {
        $page = PurchaseOrder::with(['vendor', 'creator'])->withCount('lines')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('vendor_id'), fn ($q) => $q->where('vendor_id', (int) $request->query('vendor_id')))
            ->latest('id')->paginate(25)->withQueryString();

        $counts = PurchaseOrder::query()->select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status');

        return response()->json([
            'data' => $page->getCollection()->map(fn (PurchaseOrder $o) => $this->summary($o))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'counts' => $counts,
        ]);
    }

    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        return response()->json(['data' => $this->detail($purchaseOrder)]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $this->validated($request);
        $order = DB::transaction(function () use ($request, $d) {
            $order = PurchaseOrder::create([
                'vendor_id' => $d['vendor_id'], 'expected_date' => $d['expected_date'] ?? null, 'notes' => $d['notes'] ?? null,
                'created_by' => $request->user()->id, 'status' => ! empty($d['send']) ? PurchaseOrder::ORDERED : PurchaseOrder::DRAFT,
                'ordered_at' => ! empty($d['send']) ? now() : null,
            ]);
            $this->syncLines($order, $d['lines']);
            Audit::log('order.created', $order, ['status' => $order->status, 'total' => $order->total]);

            return $order;
        });

        return response()->json(['data' => $this->detail($order)], 201);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_unless($purchaseOrder->status === PurchaseOrder::DRAFT, 409, 'Only a draft order can be edited. Cancel it and raise a new one instead.');
        $d = $this->validated($request);

        DB::transaction(function () use ($purchaseOrder, $d) {
            $purchaseOrder->update(['vendor_id' => $d['vendor_id'], 'expected_date' => $d['expected_date'] ?? null, 'notes' => $d['notes'] ?? null]);
            $this->syncLines($purchaseOrder, $d['lines']);
            if (! empty($d['send'])) {
                $purchaseOrder->update(['status' => PurchaseOrder::ORDERED, 'ordered_at' => now()]);
            }
            Audit::log('order.updated', $purchaseOrder, ['total' => $purchaseOrder->total]);
        });

        return response()->json(['data' => $this->detail($purchaseOrder->fresh())]);
    }

    public function send(PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_unless($purchaseOrder->status === PurchaseOrder::DRAFT, 409, 'Only a draft order can be sent.');
        $purchaseOrder->update(['status' => PurchaseOrder::ORDERED, 'ordered_at' => now()]);
        Audit::log('order.sent', $purchaseOrder);

        return response()->json(['data' => $this->detail($purchaseOrder->fresh())]);
    }

    public function cancel(PurchaseOrder $purchaseOrder): JsonResponse
    {
        abort_unless(in_array($purchaseOrder->status, [PurchaseOrder::DRAFT, PurchaseOrder::ORDERED], true), 409,
            'An order that has been partly or fully received cannot be cancelled.');
        $purchaseOrder->update(['status' => PurchaseOrder::CANCELLED]);
        Audit::log('order.cancelled', $purchaseOrder);

        return response()->json(['data' => $this->detail($purchaseOrder->fresh())]);
    }

    /** Book in a delivery against this order. */
    public function receive(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $d = GoodsReceiptController::validateDelivery($request);
        $this->purchasing->receive($request->user(), Vendor::findOrFail($purchaseOrder->vendor_id), $d, $purchaseOrder);

        return response()->json(['data' => $this->detail($purchaseOrder->fresh())]);
    }

    private function syncLines(PurchaseOrder $order, array $lines): void
    {
        $order->lines()->delete();
        $total = 0.0;
        foreach ($lines as $l) {
            $order->lines()->create(['item_id' => $l['item_id'], 'quantity' => round((float) $l['quantity'], 2), 'unit_cost' => round((float) $l['unit_cost'], 2)]);
            $total += round((float) $l['quantity'] * (float) $l['unit_cost'], 2);
        }
        $order->update(['total' => round($total, 2)]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'expected_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'send' => ['boolean'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);
    }

    private function summary(PurchaseOrder $o): array
    {
        return [
            'id' => $o->id, 'number' => $o->number, 'vendor' => $o->vendor?->name, 'vendorId' => $o->vendor_id, 'status' => $o->status, 'total' => $o->total,
            'lines' => $o->lines_count ?? null, 'expectedDate' => $o->expected_date?->toDateString(), 'orderedAt' => $o->ordered_at?->toIso8601String(),
            'createdAt' => $o->created_at->toIso8601String(), 'createdBy' => $o->creator?->name,
        ];
    }

    private function detail(PurchaseOrder $o): array
    {
        $o->load(['vendor', 'creator', 'lines.item', 'receipts.lines.item', 'receipts.receiver']);

        return $this->summary($o) + [
            'notes' => $o->notes,
            'items' => $o->lines->map(fn ($l) => [
                'id' => $l->id, 'itemId' => $l->item_id, 'name' => $l->item?->name, 'unit' => $l->item?->unit, 'quantity' => $l->quantity,
                'received' => $l->received_quantity, 'remaining' => $l->remaining(), 'unitCost' => $l->unit_cost, 'total' => round($l->quantity * $l->unit_cost, 2),
            ]),
            'receipts' => $o->receipts->map(fn ($r) => ['id' => $r->id, 'number' => $r->number, 'date' => $r->received_date->toDateString(), 'total' => $r->total_amount, 'by' => $r->receiver?->name]),
        ];
    }
}

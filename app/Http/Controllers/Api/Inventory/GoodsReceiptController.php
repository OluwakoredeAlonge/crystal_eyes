<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Vendor;
use App\Services\PurchasingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Deliveries booked in from vendors (with or without an order). */
class GoodsReceiptController extends Controller
{
    public function __construct(private PurchasingService $purchasing) {}

    public function index(Request $request): JsonResponse
    {
        $page = GoodsReceipt::with(['vendor', 'receiver', 'order'])->withCount('lines')
            ->when($request->filled('vendor_id'), fn ($q) => $q->where('vendor_id', (int) $request->query('vendor_id')))
            ->latest('received_date')->latest('id')->paginate(25)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (GoodsReceipt $r) => $this->row($r))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(GoodsReceipt $goodsReceipt): JsonResponse
    {
        $goodsReceipt->load(['vendor', 'receiver', 'order', 'lines.item']);

        return response()->json(['data' => $this->row($goodsReceipt) + ['items' => $goodsReceipt->lines->map(fn ($l) => [
            'name' => $l->item?->name, 'unit' => $l->item?->unit, 'quantity' => $l->quantity, 'unitCost' => $l->unit_cost, 'total' => $l->total, 'batch' => $l->batch_number, 'expiry' => $l->expiry_date,
        ])]]);
    }

    /** A delivery with no order behind it. */
    public function store(Request $request): JsonResponse
    {
        $d = self::validateDelivery($request, true);
        $receipt = $this->purchasing->receive($request->user(), Vendor::findOrFail($d['vendor_id']), $d);

        return response()->json(['data' => $this->row($receipt)], 201);
    }

    public static function validateDelivery(Request $request, bool $withVendor = false): array
    {
        return $request->validate([
            ...($withVendor ? ['vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('is_active', true)->whereNull('deleted_at')]] : []),
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'waybill_number' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date', 'after_or_equal:received_date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(['cash', 'transfer', 'pos', 'cheque'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.batch_number' => ['nullable', 'string', 'max:60'],
            'lines.*.expiry_date' => ['nullable', 'date', 'after:today'],
        ], ['lines.*.expiry_date.after' => 'A delivered item cannot already be expired.']);
    }

    private function row(GoodsReceipt $r): array
    {
        return [
            'id' => $r->id, 'number' => $r->number, 'vendor' => $r->vendor?->name, 'vendorId' => $r->vendor_id, 'date' => $r->received_date->toDateString(),
            'waybill' => $r->waybill_number, 'total' => $r->total_amount, 'order' => $r->order?->number, 'orderId' => $r->purchase_order_id,
            'receivedBy' => $r->receiver?->name, 'lines' => $r->lines_count ?? null, 'dueDate' => $r->due_date?->toDateString(), 'note' => $r->note,
        ];
    }
}

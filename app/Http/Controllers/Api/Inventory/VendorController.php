<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Services\PurchasingService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VendorController extends Controller
{
    public function __construct(private PurchasingService $purchasing) {}

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $filter = Vendor::query()
            ->when($request->query('active') === '1', fn ($b) => $b->where('is_active', true))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('contact_person', 'like', "%{$q}%")));
        $query = (clone $filter)->withSum('receipts', 'total_amount')->withSum('payments', 'amount')->orderBy('name');

        // The vendors screen asks for a page; the dropdowns elsewhere ask for everybody.
        if ($request->has('page')) {
            $page = $query->paginate(25)->withQueryString();
            $ids = (clone $filter)->select('id');
            $owed = round((float) \App\Models\GoodsReceipt::whereIn('vendor_id', $ids)->sum('total_amount') - (float) \App\Models\VendorPayment::whereIn('vendor_id', $ids)->sum('amount'), 2);

            return response()->json([
                'data' => $page->getCollection()->map(fn (Vendor $v) => $this->row($v) + ['outstanding' => round((float) $v->receipts_sum_total_amount - (float) $v->payments_sum_amount, 2)])->values(),
                'totalOwed' => $owed,
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            ]);
        }

        $vendors = $query->get();
        $rows = $vendors->map(fn (Vendor $v) => $this->row($v) + ['outstanding' => round((float) $v->receipts_sum_total_amount - (float) $v->payments_sum_amount, 2)]);

        return response()->json(['data' => $rows, 'totalOwed' => round($rows->sum('outstanding'), 2)]);
    }

    public function show(Vendor $vendor): JsonResponse
    {
        $account = $this->purchasing->ledger($vendor);

        return response()->json([
            'data' => $this->row($vendor) + ['outstanding' => $account['outstanding']],
            'ledger' => $account['ledger'],
            'open' => $account['open'],
            'overdue' => $account['overdue'],
            'totals' => ['delivered' => round((float) $vendor->receipts()->sum('total_amount'), 2), 'paid' => round((float) $vendor->payments()->sum('amount'), 2)],
            'orders' => $vendor->purchaseOrders()->latest()->limit(8)->get()->map(fn (PurchaseOrder $o) => ['id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'total' => $o->total, 'date' => $o->created_at->toDateString()]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $vendor = Vendor::create($this->validated($request));
        Audit::log('vendor.created', $vendor, ['name' => $vendor->name]);

        return response()->json(['data' => $this->row($vendor) + ['outstanding' => 0.0]], 201);
    }

    public function update(Request $request, Vendor $vendor): JsonResponse
    {
        $vendor->update($this->validated($request));
        Audit::log('vendor.updated', $vendor, ['name' => $vendor->name]);

        return response()->json(['data' => $this->row($vendor->fresh()) + ['outstanding' => $vendor->outstanding()]]);
    }

    /** A vendor with history is switched off rather than erased, so old deliveries and payments still make sense. */
    public function destroy(Vendor $vendor): JsonResponse
    {
        $vendor->update(['is_active' => false]);
        Audit::log('vendor.deactivated', $vendor, ['name' => $vendor->name]);

        return response()->json(['ok' => true]);
    }

    public function pay(Request $request, Vendor $vendor): JsonResponse
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'method' => ['required', Rule::in(['cash', 'transfer', 'pos', 'cheque'])],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $this->purchasing->pay($request->user(), $vendor, (float) $d['amount'], $d['method'], $d['paid_on'], $d['reference'] ?? null, $d['note'] ?? null);

        return $this->show($vendor->fresh());
    }

    private function row(Vendor $v): array
    {
        return [
            'id' => $v->id, 'name' => $v->name, 'category' => $v->category, 'contactPerson' => $v->contact_person, 'phone' => $v->phone, 'email' => $v->email,
            'address' => $v->address, 'paymentTerms' => $v->payment_terms, 'creditLimit' => $v->credit_limit, 'bankName' => $v->bank_name,
            'accountNumber' => $v->account_number, 'accountName' => $v->account_name, 'notes' => $v->notes, 'isActive' => $v->is_active,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:40'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'payment_terms' => ['required', Rule::in(array_keys(config('inventory.vendor_terms')))],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:20'],
            'account_name' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);
    }
}

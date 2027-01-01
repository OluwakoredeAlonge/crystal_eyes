<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales) {}

    /** Sales history. Without "see everybody's sales" a person only ever gets the sales they made themselves. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'status' => ['nullable', Rule::in(['completed', 'partially_refunded', 'refunded'])]]);
        $query = $this->filtered($request);

        $summary = $this->summary($request, clone $query);
        $page = (clone $query)->with(['seller', 'patient', 'payments'])->withCount('lines')->withSum('returns', 'refund_amount')
            ->latest('id')->paginate(25)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (Sale $s) => $this->row($s))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'summary' => $summary,
            'sellers' => $request->user()->hasPermission('view_all_sales')
                ? \App\Models\User::whereIn('id', Sale::query()->select('sold_by'))->orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['lines', 'payments', 'returns.returnedBy', 'returns.line', 'seller', 'patient', 'visit']);
        $sale->returns_sum_refund_amount = $sale->returns->sum('refund_amount');
        $user = $request->user();

        return response()->json(['data' => $this->row($sale) + [
            'subtotal' => $sale->subtotal, 'tendered' => $sale->amount_tendered, 'change' => $sale->change_given, 'reprints' => $sale->reprint_count,
            'visitId' => $sale->visit_id,
            'lines' => $sale->lines->map(fn (SaleItem $l) => [
                'id' => $l->id, 'name' => $l->item_name, 'quantity' => $l->quantity, 'unitPrice' => $l->unit_price, 'total' => $l->total,
                'returned' => $l->returned_quantity, 'returnable' => $l->returnable(),
            ]),
            'payments' => $sale->payments->map(fn ($p) => ['method' => $p->method, 'amount' => $p->amount, 'reference' => $p->reference]),
            'returns' => $sale->returns->map(fn ($r) => [
                'id' => $r->id, 'item' => $r->line?->item_name, 'quantity' => $r->quantity, 'refund' => $r->refund_amount, 'method' => $r->refund_method,
                'restocked' => $r->restocked, 'reason' => $r->reason, 'by' => $r->returnedBy?->name, 'at' => $r->created_at->toIso8601String(),
            ]),
            'can' => ['refund' => $user->hasPermission('process_returns'), 'reprint' => $user->hasPermission('reprint_receipts') || $this->withinGrace($sale, $user)],
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'items.*.medication_order_id' => ['nullable', 'integer', 'exists:medication_orders,id'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', Rule::in(array_keys(config('inventory.payment_methods')))],
            'payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:120'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'visit_id' => ['nullable', 'integer', 'exists:visits,id'],
            'customer_name' => ['nullable', 'string', 'max:160'],
        ]);

        $sale = $this->sales->create($request->user(), $d);

        return response()->json(['data' => ['id' => $sale->id, 'number' => $sale->number, 'total' => $sale->total, 'change' => $sale->change_given,
            'receiptUrl' => route('inventory.receipt', $sale, false)]], 201);
    }

    public function refund(Request $request, Sale $sale): JsonResponse
    {
        $d = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sale_item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(array_keys(config('inventory.payment_methods')))],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'restock' => ['required', 'boolean'],
        ]);
        $this->sales->refund($request->user(), $sale, $d['lines'], $d['method'], $d['reason'], (bool) $d['restock']);

        return $this->show($request, $sale->fresh());
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['seller', 'patient', 'payments'])->withSum('returns', 'refund_amount')->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Date', 'Customer', 'Sold by', 'Subtotal', 'Discount', 'Total', 'Refunded', 'Status', 'Payment methods']);
            $query->limit(10000)->get()->each(function (Sale $s) use ($out) {
                $r = $this->row($s);
                fputcsv($out, [$r['number'], $s->created_at->format('Y-m-d H:i'), $r['customer'], $r['soldBy'], $s->subtotal, $s->discount, $s->total, $r['refunded'], $s->status, implode('+', $r['methods'])]);
            });
            fclose($out);
        }, 'sales-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filtered(Request $request): Builder
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        return Sale::query()
            ->when(! $user->hasPermission('view_all_sales'), fn ($b) => $b->where('sold_by', $user->id))
            ->when($request->filled('user_id') && $user->hasPermission('view_all_sales'), fn ($b) => $b->where('sold_by', (int) $request->query('user_id')))
            ->when($request->filled('from'), fn ($b) => $b->where('created_at', '>=', $request->query('from').' 00:00:00'))
            ->when($request->filled('to'), fn ($b) => $b->where('created_at', '<=', $request->query('to').' 23:59:59'))
            ->when($request->filled('status'), fn ($b) => $b->where('status', $request->query('status')))
            ->when($request->filled('method'), fn ($b) => $b->whereHas('payments', fn ($p) => $p->where('method', $request->query('method'))))
            ->when($q !== '', fn ($b) => $b->where(function ($w) use ($q) {
                $digits = (int) preg_replace('/\D/', '', $q);
                $w->where('customer_name', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$q}%")->orWhere('mrn', 'like', "%{$q}%"));
                if ($digits > 0) {
                    $w->orWhere('id', $digits);
                }
            }));
    }

    private function summary(Request $request, Builder $query): array
    {
        $ids = (clone $query)->reorder()->select('sales.id');
        $gross = (float) (clone $query)->reorder()->sum('total');
        $refunds = (float) \App\Models\SaleReturn::whereIn('sale_id', $ids)->sum('refund_amount');
        $out = [
            'count' => (clone $query)->reorder()->count(),
            'gross' => round($gross, 2),
            'discounts' => round((float) (clone $query)->reorder()->sum('discount'), 2),
            'refunds' => round($refunds, 2),
            'net' => round($gross - $refunds, 2),
            'byMethod' => SalePayment::whereIn('sale_id', $ids)->selectRaw('method, SUM(amount) as total')->groupBy('method')->pluck('total', 'method')->map(fn ($v) => round((float) $v, 2)),
        ];
        if ($request->user()->canSeeCosts()) {
            $cogs = (float) SaleItem::whereIn('sale_id', $ids)->selectRaw('SUM(COALESCE(unit_cost,0) * (quantity - returned_quantity)) as c')->value('c');
            $out['profit'] = round($gross - $refunds - $cogs, 2);
        }

        return $out;
    }

    private function row(Sale $s): array
    {
        return [
            'id' => $s->id, 'number' => $s->number, 'at' => $s->created_at->toIso8601String(),
            'customer' => $s->patient?->name ?? ($s->customer_name ?: 'Walk-in customer'), 'patientId' => $s->patient_id, 'mrn' => $s->patient?->mrn,
            'soldBy' => $s->seller?->name, 'soldById' => $s->sold_by, 'items' => $s->lines_count ?? null,
            'total' => $s->total, 'discount' => $s->discount, 'refunded' => round((float) ($s->returns_sum_refund_amount ?? 0), 2),
            'status' => $s->status, 'methods' => $s->payments->pluck('method')->unique()->values(),
        ];
    }

    private function authorizeSale(Request $request, Sale $sale): void
    {
        abort_if(! $request->user()->hasPermission('view_all_sales') && $sale->sold_by !== $request->user()->id, 404);
    }

    private function withinGrace(Sale $sale, $user): bool
    {
        return $sale->sold_by === $user->id && $sale->created_at->gte(now()->subMinutes((int) config('inventory.receipt_grace_minutes')));
    }
}

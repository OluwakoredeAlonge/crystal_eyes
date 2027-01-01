<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockLedger;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function __construct(private StockLedger $ledger) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Item::query()->with('vendor')
            ->when($request->query('active', '1') !== 'all', fn ($b) => $b->where('is_active', $request->query('active', '1') === '1'))
            ->when($request->filled('category'), fn ($b) => $b->where('category', $request->query('category')))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('barcode', $q)))
            ->when($request->query('stock') === 'out', fn ($b) => $b->where('stock_quantity', '<=', 0))
            ->when($request->query('stock') === 'low', fn ($b) => $b->where('stock_quantity', '>', 0)
                ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [config('inventory.low_stock_default')]))
            ->when($request->query('stock') === 'expiring', fn ($b) => $b->whereHas('batches', fn ($x) => $x->where('quantity', '>', 0)
                ->whereNotNull('expiry_date')->where('expiry_date', '<=', today()->addDays((int) config('inventory.expiry_warn_days'))->toDateString())))
            ->orderBy('name');

        return ItemResource::collection($query->paginate(50)->withQueryString())->additional(['summary' => $this->summary($request)]);
    }

    /** Headline numbers over every active item (not just the current page). */
    private function summary(Request $request): array
    {
        $all = Item::where('is_active', true)->get();
        $out = [
            'total' => $all->count(),
            'low' => $all->filter->isLow()->count(),
            'out' => $all->filter->isOut()->count(),
            'expiring' => $all->filter->expiresSoon()->count(),
            'retailValue' => round($all->sum(fn (Item $i) => $i->stock_quantity * $i->price), 2),
        ];
        if ($request->user()->canSeeCosts()) {
            $out['costValue'] = round($all->sum(fn (Item $i) => $i->stock_quantity * ($i->cost_price ?? 0)), 2);
        }

        return $out;
    }

    /** A short list for pickers (selling, ordering, receiving). */
    public function lookup(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $items = Item::where('is_active', true)
            ->when($request->boolean('sellable'), fn ($b) => $b->whereHas('batches', fn ($x) => $x->where('quantity', '>', 0)
                ->where(fn ($d) => $d->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('barcode', $q)))
            ->orderBy('name')->limit($request->boolean('all') ? 500 : 20)->get();

        return response()->json(['data' => ItemResource::collection($items)->resolve($request)]);
    }

    public function show(Item $item): ItemResource
    {
        return new ItemResource($item->load('vendor'));
    }

    /** Every batch of an item still holding stock, soonest expiry first, with where it came from. */
    public function batches(Item $item): JsonResponse
    {
        $days = (int) config('inventory.expiry_warn_days');

        return response()->json(['data' => $item->batches()->where('quantity', '>', 0)->with('receipt.vendor')->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->get()->map(fn ($b) => [
            'id' => $b->id, 'batch' => $b->batch_number, 'expiry' => $b->expiry_date?->toDateString(), 'quantity' => $b->quantity, 'receivedOn' => $b->received_on->toDateString(),
            'vendor' => $b->receipt?->vendor?->name, 'delivery' => $b->receipt?->number, 'expired' => $b->isExpired(), 'soon' => ! $b->isExpired() && $b->expiresWithin($days),
        ])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $opening = round((float) $request->input('openingStock', 0), 2);
        $extra = $request->validate([
            'openingStock' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'openingBatch' => ['nullable', 'string', 'max:60'],
            'openingExpiry' => ['nullable', 'date', 'after:today'],
        ]);
        if ($opening > 0 && $data['category'] === 'medication' && empty($extra['openingExpiry'])) {
            throw ValidationException::withMessages(['openingExpiry' => 'Enter the expiry date of the medication you are adding.']);
        }

        $item = DB::transaction(function () use ($data, $opening) {
            $item = Item::create($data);
            if ($opening > 0) {
                $this->ledger->move($item, StockMovement::OPENING, $opening, 'Opening stock', null, $item->cost_price, null, $extra['openingBatch'] ?? null, $extra['openingExpiry'] ?? null);
            }
            Audit::log('item.created', $item, ['name' => $item->name]);

            return $item;
        });

        return (new ItemResource($item->fresh('vendor')))->response()->setStatusCode(201);
    }

    public function update(Request $request, Item $item): ItemResource
    {
        $item->update($this->validated($request, $item));
        Audit::log('item.updated', $item, ['name' => $item->name]);

        return new ItemResource($item->fresh('vendor'));
    }

    /** Items with history are never deleted: they are switched off so old sales and movements still read correctly. */
    public function destroy(Item $item): JsonResponse
    {
        $item->update(['is_active' => false]);
        Audit::log('item.deactivated', $item, ['name' => $item->name]);

        return response()->json(['ok' => true]);
    }

    /** Correct the count. Adding and removing are separate permissions, and both need a reason. */
    public function adjust(Request $request, Item $item): ItemResource
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['add', 'remove'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'reason' => ['required', 'string', 'min:3', 'max:120'],
        ]);
        abort_unless($request->user()->hasPermission($data['type'] === 'add' ? 'stock_adjustments' : 'stock_reductions'), 403,
            $data['type'] === 'add' ? 'You have not been given permission to add to stock.' : 'You have not been given permission to remove stock.');

        $signed = $data['type'] === 'add' ? (float) $data['quantity'] : -(float) $data['quantity'];
        DB::transaction(function () use ($item, $signed, $data) {
            $move = $this->ledger->move($item, StockMovement::ADJUSTMENT, $signed, $data['reason']);
            Audit::log('stock.adjusted', $item, ['change' => $signed, 'after' => $move->balance_after, 'reason' => $data['reason']]);
        });

        return new ItemResource($item->fresh('vendor'));
    }

    public function writeOff(Request $request, Item $item): ItemResource
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'reason' => ['required', Rule::in(array_keys(config('inventory.write_off_reasons')))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($item, $data) {
            $label = config('inventory.write_off_reasons')[$data['reason']];
            $move = $this->ledger->move($item, StockMovement::WRITE_OFF, -(float) $data['quantity'], $label, null, $item->cost_price, $data['note'] ?? null);
            Audit::log('stock.written_off', $item, ['quantity' => (float) $data['quantity'], 'reason' => $label, 'after' => $move->balance_after]);
        });

        return new ItemResource($item->fresh('vendor'));
    }

    private function validated(Request $request, ?Item $item = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(array_keys(config('inventory.categories')))],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('items', 'barcode')->ignore($item?->id)],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'low_stock_threshold' => ['nullable', 'numeric', 'min:0'],
            'reorder_quantity' => ['nullable', 'numeric', 'min:0'],
            'default_vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'is_dispensable' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
    }
}

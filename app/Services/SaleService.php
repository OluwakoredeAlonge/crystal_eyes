<?php

namespace App\Services;

use App\Models\Item;
use App\Models\MedicationOrder;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Visit;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Selling and refunding. Prices and totals are always worked out here from the database, never trusted from the browser. */
class SaleService
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @param  array{items: array, payments: array, discount?: float, patient_id?: int|null, visit_id?: int|null, customer_name?: string|null}  $d
     */
    public function create(User $user, array $d): Sale
    {
        $discount = round((float) ($d['discount'] ?? 0), 2);
        if ($discount > 0 && ! $user->hasPermission('give_discounts')) {
            abort(403, 'You have not been given permission to give discounts.');
        }

        $linked = collect($d['items'])->whereNotNull('medication_order_id');
        if ($linked->isNotEmpty() && ! $user->hasPermission('dispense_prescriptions')) {
            abort(403, 'You have not been given permission to dispense prescriptions.');
        }

        // Somebody allowed to dispense but not to make sales may only sell the drugs prescribed to the patient.
        if (! $user->hasPermission('make_sales') && collect($d['items'])->contains(fn ($l) => empty($l['medication_order_id']))) {
            abort(403, 'You have not been given permission to sell items other than prescribed drugs.');
        }

        return DB::transaction(function () use ($user, $d, $discount) {
            // Locked in id order so two sales touching the same items can never deadlock or oversell.
            $items = Item::whereIn('id', collect($d['items'])->pluck('item_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $lines = [];
            $subtotal = 0.0;
            foreach ($d['items'] as $row) {
                $item = $items->get($row['item_id']);
                if (! $item || ! $item->is_active) {
                    throw ValidationException::withMessages(['items' => 'One of the items is no longer available for sale.']);
                }
                $qty = round((float) $row['quantity'], 2);
                $total = round($item->price * $qty, 2);
                $subtotal += $total;
                $lines[] = compact('item', 'qty', 'total') + ['medication_order_id' => $row['medication_order_id'] ?? null];
            }
            $subtotal = round($subtotal, 2);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'The discount cannot be more than the sale total.']);
            }
            $total = round($subtotal - $discount, 2);

            // Payments: what was handed over, with any change taken off the cash line so the lines add up to the total.
            $tendered = round((float) collect($d['payments'])->sum('amount'), 2);
            if ($tendered + 0.001 < $total) {
                throw ValidationException::withMessages(['payments' => 'The payment is less than the total of '.number_format($total, 2).'.']);
            }
            $change = round($tendered - $total, 2);
            $cash = round((float) collect($d['payments'])->where('method', 'cash')->sum('amount'), 2);
            if ($change > 0 && $change > $cash + 0.001) {
                throw ValidationException::withMessages(['payments' => 'Change can only be given back from cash.']);
            }

            $visit = ! empty($d['visit_id']) ? Visit::find($d['visit_id']) : null;

            $sale = Sale::create([
                'patient_id' => $visit?->patient_id ?? ($d['patient_id'] ?? null),
                'visit_id' => $visit?->id,
                'customer_name' => $d['customer_name'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'amount_tendered' => $tendered,
                'change_given' => $change,
                'sold_by' => $user->id,
            ]);

            foreach ($lines as $l) {
                /** @var Item $item */
                $item = $l['item'];
                $line = SaleItem::create([
                    'sale_id' => $sale->id, 'item_id' => $item->id, 'item_name' => $item->name, 'quantity' => $l['qty'],
                    'unit_price' => $item->price, 'unit_cost' => $item->cost_price, 'total' => $l['total'],
                ]);
                $this->ledger->move($item, StockMovement::SALE, -$l['qty'], null, $sale, $item->cost_price);

                if ($l['medication_order_id']) {
                    $this->markDispensed((int) $l['medication_order_id'], $visit, $line);
                }
            }

            $remaining = $change;
            foreach ($d['payments'] as $p) {
                $amount = round((float) $p['amount'], 2);
                if ($p['method'] === 'cash' && $remaining > 0) {
                    $take = min($remaining, $amount);
                    $amount = round($amount - $take, 2);
                    $remaining = round($remaining - $take, 2);
                }
                if ($amount > 0) {
                    $sale->payments()->create(['method' => $p['method'], 'amount' => $amount, 'reference' => $p['reference'] ?? null]);
                }
            }

            Audit::log('sale.created', $sale, ['total' => $total, 'discount' => $discount, 'visit_id' => $visit?->id]);

            return $sale->load(['lines', 'payments', 'seller', 'patient']);
        });
    }

    private function markDispensed(int $orderId, ?Visit $visit, SaleItem $line): void
    {
        $order = MedicationOrder::whereKey($orderId)->lockForUpdate()->first();
        $belongs = $order && $visit && $order->consultation()->where('visit_id', $visit->id)->exists();
        if (! $belongs) {
            throw ValidationException::withMessages(['items' => 'A prescribed drug does not belong to the selected visit.']);
        }
        if ($order->dispensed_at) {
            throw ValidationException::withMessages(['items' => "{$order->drug} has already been dispensed for this visit."]);
        }
        $order->forceFill(['dispensed_at' => now(), 'dispensed_sale_item_id' => $line->id])->save();
    }

    /**
     * Take goods back and refund. The refund is the line's price less its share of any discount, so a discounted sale is never
     * refunded for more than was actually paid. $restock says whether the goods go back on the shelf (they do not when damaged).
     *
     * @param  array<int, array{sale_item_id: int, quantity: float}>  $lines
     */
    public function refund(User $user, Sale $sale, array $lines, string $method, ?string $reason, bool $restock): Sale
    {
        return DB::transaction(function () use ($user, $sale, $lines, $method, $reason, $restock) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $share = $sale->subtotal > 0 ? 1 - ($sale->discount / $sale->subtotal) : 1;

            foreach ($lines as $row) {
                $line = SaleItem::where('sale_id', $sale->id)->whereKey($row['sale_item_id'])->lockForUpdate()->first();
                $qty = round((float) $row['quantity'], 2);
                if (! $line || $qty <= 0 || $qty > $line->returnable() + 0.001) {
                    throw ValidationException::withMessages(['lines' => 'You cannot return more than was sold and not yet returned.']);
                }

                $return = SaleReturn::create([
                    'sale_id' => $sale->id, 'sale_item_id' => $line->id, 'item_id' => $line->item_id, 'quantity' => $qty,
                    'refund_amount' => round($line->unit_price * $qty * $share, 2), 'refund_method' => $method,
                    'restocked' => $restock, 'reason' => $reason, 'returned_by' => $user->id,
                ]);
                $line->increment('returned_quantity', $qty);

                if ($restock) {
                    $this->ledger->move($line->item, StockMovement::RETURN, $qty, $reason, $return, $line->unit_cost, null, null, null, $sale);
                }
            }

            $left = $sale->lines()->get()->sum(fn (SaleItem $l) => $l->returnable());
            $sale->update(['status' => $left <= 0.001 ? Sale::REFUNDED : Sale::PARTIAL]);

            Audit::log('sale.refunded', $sale, ['refunded_now' => round($sale->returns()->latest('id')->take(count($lines))->sum('refund_amount'), 2), 'restock' => $restock]);

            return $sale->load(['lines', 'payments', 'returns', 'seller', 'patient']);
        });
    }
}

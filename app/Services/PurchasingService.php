<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Booking in deliveries, paying vendors and building a vendor's running ledger. */
class PurchasingService
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * Book in a delivery. Adds the goods to stock, adds the cost to what is owed to the vendor, optionally records a payment
     * made at the door, and (when it is against an order) moves that order to partial or received.
     *
     * @param  array{lines: array, received_date: string, waybill_number?: ?string, due_date?: ?string, note?: ?string,
     *     payment_amount?: float, payment_method?: ?string, payment_reference?: ?string}  $d
     */
    public function receive(User $user, Vendor $vendor, array $d, ?PurchaseOrder $order = null): GoodsReceipt
    {
        return DB::transaction(function () use ($user, $vendor, $d, $order) {
            if ($order) {
                $order = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail()->load('lines');
                if (! $order->isOpen() || $order->vendor_id !== $vendor->id) {
                    throw ValidationException::withMessages(['order' => 'This order is not open for receiving.']);
                }
            }

            $total = 0.0;
            $lines = [];
            foreach ($d['lines'] as $row) {
                $qty = round((float) $row['quantity'], 2);
                $cost = round((float) $row['unit_cost'], 2);
                if ($order) {
                    $poLine = $order->lines->firstWhere('item_id', (int) $row['item_id']);
                    if (! $poLine || $qty > $poLine->remaining() + 0.001) {
                        throw ValidationException::withMessages(['lines' => 'You cannot receive more than is still outstanding on the order.']);
                    }
                }
                $expiry = $row['expiry_date'] ?? null;
                if (! $expiry && Item::whereKey($row['item_id'])->value('category') === 'medication') {
                    throw ValidationException::withMessages(['lines' => 'Enter the expiry date for every medication delivered.']);
                }
                $lines[] = ['item_id' => (int) $row['item_id'], 'quantity' => $qty, 'unit_cost' => $cost, 'total' => round($qty * $cost, 2),
                    'batch_number' => ($row['batch_number'] ?? null) ?: null, 'expiry_date' => $expiry ?: null];
                $total += round($qty * $cost, 2);
            }
            $total = round($total, 2);

            $paid = round((float) ($d['payment_amount'] ?? 0), 2);
            if ($paid > $total + 0.001) {
                throw ValidationException::withMessages(['payment_amount' => 'The payment cannot be more than the delivery total.']);
            }
            if ($paid > 0 && empty($d['payment_method'])) {
                throw ValidationException::withMessages(['payment_method' => 'Choose how the vendor was paid.']);
            }
            if ($vendor->credit_limit > 0 && $vendor->outstanding() + ($total - $paid) > $vendor->credit_limit + 0.001) {
                throw ValidationException::withMessages(['vendor' => "This delivery would take what is owed to {$vendor->name} over their credit limit of ".number_format($vendor->credit_limit, 2).'.']);
            }

            $receipt = GoodsReceipt::create([
                'vendor_id' => $vendor->id, 'purchase_order_id' => $order?->id, 'received_by' => $user->id,
                'received_date' => $d['received_date'], 'waybill_number' => $d['waybill_number'] ?? null,
                'total_amount' => $total, 'due_date' => $d['due_date'] ?? null, 'note' => $d['note'] ?? null,
            ]);

            foreach ($lines as $l) {
                $receipt->lines()->create($l);
                $item = Item::findOrFail($l['item_id']);
                $this->ledger->move($item, StockMovement::RECEIPT, $l['quantity'], null, $receipt, $l['unit_cost'], null, $l['batch_number'], $l['expiry_date']);
                // The latest price paid becomes the item's cost, which is what profit is worked out against.
                $item->forceFill(['cost_price' => $l['unit_cost']])->save();

                if ($order) {
                    $order->lines->firstWhere('item_id', $l['item_id'])->increment('received_quantity', $l['quantity']);
                }
            }

            if ($order) {
                $order->load('lines');
                $order->update(['status' => $order->lines->every(fn ($l) => $l->remaining() <= 0.001) ? PurchaseOrder::RECEIVED : PurchaseOrder::PARTIAL]);
            }

            if ($paid > 0) {
                VendorPayment::create([
                    'vendor_id' => $vendor->id, 'goods_receipt_id' => $receipt->id, 'paid_on' => $d['received_date'], 'amount' => $paid,
                    'method' => $d['payment_method'], 'reference' => $d['payment_reference'] ?? null, 'recorded_by' => $user->id,
                    'note' => 'Paid on delivery',
                ]);
            }

            Audit::log('delivery.received', $receipt, ['vendor' => $vendor->name, 'total' => $total, 'paid' => $paid]);

            return $receipt->load(['lines.item', 'vendor', 'order']);
        });
    }

    public function pay(User $user, Vendor $vendor, float $amount, string $method, string $paidOn, ?string $reference, ?string $note): VendorPayment
    {
        return DB::transaction(function () use ($user, $vendor, $amount, $method, $paidOn, $reference, $note) {
            $vendor = Vendor::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
            $amount = round($amount, 2);
            $owed = $vendor->outstanding();

            if ($amount <= 0 || $amount > $owed + 0.001) {
                throw ValidationException::withMessages(['amount' => $owed <= 0
                    ? "Nothing is owed to {$vendor->name}."
                    : 'The payment cannot be more than the '.number_format($owed, 2).' owed to '.$vendor->name.'.']);
            }

            $payment = VendorPayment::create([
                'vendor_id' => $vendor->id, 'paid_on' => $paidOn, 'amount' => $amount, 'method' => $method,
                'reference' => $reference, 'recorded_by' => $user->id, 'note' => $note,
            ]);
            Audit::log('vendor.paid', $payment, ['vendor' => $vendor->name, 'amount' => $amount]);

            return $payment;
        });
    }

    /**
     * A vendor's account: every delivery (owed) and payment (paid) in date order with the running balance, plus the
     * deliveries still unsettled. Payments settle the oldest delivery first, which is what decides what is overdue.
     *
     * @return array{ledger: Collection, open: Collection, outstanding: float, overdue: float}
     */
    public function ledger(Vendor $vendor): array
    {
        $receipts = $vendor->receipts()->orderBy('received_date')->orderBy('id')->get();
        $payments = $vendor->payments()->orderBy('paid_on')->orderBy('id')->get();

        $rows = $receipts->map(fn ($r) => ['date' => $r->received_date->toDateString(), 'sort' => 0, 'id' => $r->id, 'type' => 'delivery',
            'ref' => $r->number, 'description' => $r->waybill_number ? 'Waybill '.$r->waybill_number : 'Delivery', 'debit' => $r->total_amount, 'credit' => 0.0])
            ->concat($payments->map(fn ($p) => ['date' => $p->paid_on->toDateString(), 'sort' => 1, 'id' => $p->id, 'type' => 'payment',
                'ref' => 'PAY-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT), 'description' => ucfirst($p->method).($p->reference ? ' · '.$p->reference : ''), 'debit' => 0.0, 'credit' => $p->amount]))
            ->sortBy([['date', 'asc'], ['sort', 'asc'], ['id', 'asc']])->values();

        $balance = 0.0;
        $rows = $rows->map(function ($r) use (&$balance) {
            $balance = round($balance + $r['debit'] - $r['credit'], 2);

            return $r + ['balance' => $balance];
        });

        $credit = (float) $payments->sum('amount');
        $open = collect();
        foreach ($receipts as $r) {
            $settled = min($r->total_amount, $credit);
            $credit = round($credit - $settled, 2);
            $left = round($r->total_amount - $settled, 2);
            if ($left > 0.001) {
                $open->push(['ref' => $r->number, 'date' => $r->received_date->toDateString(), 'due_date' => $r->due_date?->toDateString(),
                    'total' => $r->total_amount, 'balance' => $left, 'overdue' => $r->due_date !== null && $r->due_date->isBefore(today())]);
            }
        }

        return ['ledger' => $rows, 'open' => $open, 'outstanding' => round($open->sum('balance'), 2), 'overdue' => round($open->where('overdue', true)->sum('balance'), 2)];
    }
}

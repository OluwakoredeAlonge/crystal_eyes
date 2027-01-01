<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place stock changes. Every change locks the item, refuses to take stock below zero, updates the quantity and the
 * batches behind it, and writes a ledger line holding the balance after it, so the ledger always adds up to the stock held.
 *
 * Batches: a delivery (or opening stock) creates a batch with its own expiry date. Anything taken out comes from the batch that
 * expires first; sales never touch expired batches. Call inside a database transaction.
 */
class StockLedger
{
    public function move(Item $item, string $type, float $quantity, ?string $reason = null, ?Model $reference = null,
        ?float $unitCost = null, ?string $note = null, ?string $batchNumber = null, ?string $expiry = null, ?Sale $returnOf = null): StockMovement
    {
        $quantity = round($quantity, 2);

        $locked = Item::withTrashed()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
        $balance = round($locked->stock_quantity + $quantity, 2);

        if ($balance < 0) {
            throw ValidationException::withMessages([
                'items' => "Only {$this->trim($locked->stock_quantity)} {$locked->unit}(s) of {$locked->name} in stock.",
            ]);
        }

        $links = $quantity > 0
            ? $this->addToBatches($locked, $type, $quantity, $unitCost, $batchNumber, $expiry, $reference, $returnOf)
            : $this->takeFromBatches($locked, $type, -$quantity);

        $locked->forceFill(['stock_quantity' => $balance])->save();
        $item->stock_quantity = $balance;
        $item->unsetRelation('liveBatches');

        $movement = StockMovement::create([
            'item_id' => $locked->id,
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balance,
            'unit_cost' => $unitCost,
            'reason' => $reason,
            'reference_type' => $reference ? $this->referenceType($reference) : null,
            'reference_id' => $reference?->getKey(),
            'user_id' => auth()->id(),
            'note' => $note,
        ]);

        foreach ($links as $batchId => $q) {
            DB::table('stock_movement_batches')->insert(['stock_movement_id' => $movement->id, 'item_batch_id' => $batchId, 'quantity' => $q]);
        }

        return $movement;
    }

    /** @return array<int, float> batch id => signed quantity */
    private function addToBatches(Item $item, string $type, float $qty, ?float $cost, ?string $number, ?string $expiry, ?Model $reference, ?Sale $returnOf): array
    {
        // Deliveries and opening stock each become their own batch with their own expiry date.
        if (in_array($type, [StockMovement::RECEIPT, StockMovement::OPENING], true)) {
            $batch = ItemBatch::create([
                'item_id' => $item->id, 'batch_number' => $number, 'expiry_date' => $expiry, 'quantity' => $qty, 'received_on' => today()->toDateString(),
                'goods_receipt_id' => $reference instanceof GoodsReceipt ? $reference->id : null, 'unit_cost' => $cost,
            ]);

            return [$batch->id => $qty];
        }

        // A customer return goes back into the batch the goods were sold from.
        if ($type === StockMovement::RETURN && $returnOf) {
            $batchId = DB::table('stock_movement_batches')->join('stock_movements', 'stock_movements.id', '=', 'stock_movement_batches.stock_movement_id')
                ->where('stock_movements.item_id', $item->id)->where('stock_movements.type', StockMovement::SALE)
                ->where('stock_movements.reference_type', 'sale')->where('stock_movements.reference_id', $returnOf->id)->orderBy('stock_movement_batches.id')->value('item_batch_id');
            if ($batchId) {
                ItemBatch::whereKey($batchId)->increment('quantity', $qty);

                return [$batchId => $qty];
            }
        }

        // Anything else found on the shelf (adjustment, count surplus) goes to the undated or latest-expiring batch, else a new undated one.
        $target = $item->liveBatches->sortByDesc(fn (ItemBatch $b) => $b->expiry_date?->timestamp ?? PHP_INT_MAX)->first();
        if ($target) {
            $target->increment('quantity', $qty);

            return [$target->id => $qty];
        }
        $batch = ItemBatch::create(['item_id' => $item->id, 'quantity' => $qty, 'received_on' => today()->toDateString()]);

        return [$batch->id => $qty];
    }

    /** @return array<int, float> batch id => signed (negative) quantity */
    private function takeFromBatches(Item $item, string $type, float $need): array
    {
        $batches = ItemBatch::where('item_id', $item->id)->where('quantity', '>', 0)->lockForUpdate()->get()
            ->sortBy(fn (ItemBatch $b) => [$b->expiry_date === null ? 1 : 0, $b->expiry_date?->timestamp, $b->id])->values();

        $expired = round($batches->filter->isExpired()->sum('quantity'), 2);
        if ($type === StockMovement::SALE) {
            $batches = $batches->reject->isExpired()->values();
        }

        if (round($batches->sum('quantity'), 2) + 0.001 < $need) {
            $left = round($batches->sum('quantity'), 2);
            throw ValidationException::withMessages([
                'items' => "Only {$this->trim($left)} {$item->unit}(s) of {$item->name} can be sold".($expired > 0 ? " ({$this->trim($expired)} expired - write it off)." : '.'),
            ]);
        }

        $links = [];
        foreach ($batches as $b) {
            if ($need <= 0.0001) {
                break;
            }
            $take = round(min($b->quantity, $need), 2);
            $b->decrement('quantity', $take);
            $links[$b->id] = -$take;
            $need = round($need - $take, 2);
        }

        return $links;
    }

    private function referenceType(Model $m): string
    {
        return match (class_basename($m)) {
            'Sale' => 'sale',
            'SaleReturn' => 'sale_return',
            'GoodsReceipt' => 'goods_receipt',
            'StockCount' => 'stock_count',
            default => strtolower(class_basename($m)),
        };
    }

    private function trim(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}

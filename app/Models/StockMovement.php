<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** One line of the stock ledger. Never edited or deleted: corrections are new lines. */
class StockMovement extends Model
{
    public const OPENING = 'opening';

    public const RECEIPT = 'receipt';

    public const SALE = 'sale';

    public const RETURN = 'return';

    public const WRITE_OFF = 'write_off';

    public const ADJUSTMENT = 'adjustment';

    public const COUNT = 'count';

    public const TYPES = [
        self::OPENING => 'Opening stock', self::RECEIPT => 'Received from vendor', self::SALE => 'Sold / dispensed', self::RETURN => 'Customer return',
        self::WRITE_OFF => 'Written off', self::ADJUSTMENT => 'Manual adjustment', self::COUNT => 'Stock count difference',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'balance_after' => 'float', 'unit_cost' => 'float'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    /** The batches this movement took from or added to (quantity on the pivot is signed). */
    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(ItemBatch::class, 'stock_movement_batches')->withPivot('quantity');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** A readable pointer to what caused this movement, e.g. "Sale RCP-000012". */
    public function referenceLabel(): ?string
    {
        return match ($this->reference_type) {
            'sale' => 'Sale '.Sale::numberFor($this->reference_id),
            'sale_return' => 'Return on '.Sale::numberFor(SaleReturn::whereKey($this->reference_id)->value('sale_id') ?? 0),
            'goods_receipt' => 'Delivery '.GoodsReceipt::numberFor($this->reference_id),
            'stock_count' => 'Stock count #'.$this->reference_id,
            default => null,
        };
    }
}

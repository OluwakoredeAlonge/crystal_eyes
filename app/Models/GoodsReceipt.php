<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A delivery booked in from a vendor. */
class GoodsReceipt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['received_date' => 'date', 'due_date' => 'date', 'total_amount' => 'float'];
    }

    public static function numberFor(int $id): string
    {
        return 'GRN-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function getNumberAttribute(): string
    {
        return self::numberFor($this->id);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}

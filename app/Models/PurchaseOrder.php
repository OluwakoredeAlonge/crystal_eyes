<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const DRAFT = 'draft';

    public const ORDERED = 'ordered';

    public const PARTIAL = 'partial';

    public const RECEIVED = 'received';

    public const CANCELLED = 'cancelled';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expected_date' => 'date', 'ordered_at' => 'datetime', 'total' => 'float'];
    }

    public static function numberFor(int $id): string
    {
        return 'PO-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function getNumberAttribute(): string
    {
        return self::numberFor($this->id);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::ORDERED, self::PARTIAL], true);
    }
}

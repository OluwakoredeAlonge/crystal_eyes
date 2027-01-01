<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const COMPLETED = 'completed';

    public const PARTIAL = 'partially_refunded';

    public const REFUNDED = 'refunded';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float', 'discount' => 'float', 'total' => 'float', 'amount_tendered' => 'float', 'change_given' => 'float',
            'first_printed_at' => 'datetime',
        ];
    }

    public static function numberFor(int $id): string
    {
        return 'RCP-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /** The receipt number printed on the slip. */
    public function getNumberAttribute(): string
    {
        return self::numberFor($this->id);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    /** Total refunded so far. */
    public function refunded(): float
    {
        return round((float) $this->returns()->sum('refund_amount'), 2);
    }
}

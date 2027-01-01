<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'stock_quantity'];

    /** Batches are needed by almost every screen (expiry, availability), so they always come with the item. */
    protected $with = ['liveBatches'];

    protected function casts(): array
    {
        return [
            'cost_price' => 'float', 'price' => 'float', 'stock_quantity' => 'float', 'low_stock_threshold' => 'float',
            'reorder_quantity' => 'float', 'expiry_date' => 'date', 'is_dispensable' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'default_vendor_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getCodeAttribute(): string
    {
        return 'ITM-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function lowThreshold(): float
    {
        return $this->low_stock_threshold ?? (float) config('inventory.low_stock_default');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ItemBatch::class);
    }

    /** Batches that still hold stock, earliest expiry first (undated last). */
    public function liveBatches(): HasMany
    {
        return $this->hasMany(ItemBatch::class)->where('quantity', '>', 0)->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->orderBy('id');
    }

    public function nextExpiry(): ?Carbon
    {
        $d = $this->liveBatches->pluck('expiry_date')->filter()->first();

        return $d ? Carbon::parse($d) : null;
    }

    /** Stock that is past its expiry date and must not be sold. */
    public function expiredQuantity(): float
    {
        return round($this->liveBatches->filter->isExpired()->sum('quantity'), 2);
    }

    /** Stock that can actually be sold or dispensed today. */
    public function availableQuantity(): float
    {
        return round($this->stock_quantity - $this->expiredQuantity(), 2);
    }

    public function isOut(): bool
    {
        return $this->availableQuantity() <= 0;
    }

    public function isLow(): bool
    {
        return ! $this->isOut() && $this->availableQuantity() <= $this->lowThreshold();
    }

    /** Whether any batch is expired or will expire within the warning window. */
    public function expiresSoon(): bool
    {
        $days = (int) config('inventory.expiry_warn_days');

        return $this->liveBatches->contains(fn (ItemBatch $b) => $b->expiresWithin($days));
    }

    /**
     * Items a prescribed drug could be dispensed from: those whose name contains the drug's first word
     * ("Latanoprost 0.005%" finds "Latanoprost 0.005% eye drops 2.5ml").
     */
    public static function matchingDrug(string $drug, Collection $items): Collection
    {
        $word = strtolower(preg_split('/[\s\d(]+/', trim($drug))[0] ?? '');
        if (strlen($word) < 3) {
            return new Collection;
        }

        return $items->filter(fn (Item $i) => str_contains(strtolower($i->name), $word))->values();
    }
}

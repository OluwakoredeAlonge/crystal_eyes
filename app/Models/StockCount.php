<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['count_date' => 'date:Y-m-d', 'finalised_at' => 'datetime'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockCountItem::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }
}

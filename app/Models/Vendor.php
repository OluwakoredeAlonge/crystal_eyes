<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['credit_limit' => 'float', 'is_active' => 'boolean'];
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VendorPayment::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /** What is owed to this vendor: everything received minus everything paid. Derived, so it cannot drift. */
    public function outstanding(): float
    {
        return round((float) $this->receipts()->sum('total_amount') - (float) $this->payments()->sum('amount'), 2);
    }
}

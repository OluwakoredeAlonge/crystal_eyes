<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Item */
class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'description' => $this->description,
            'barcode' => $this->barcode,
            'price' => $this->price,
            // What it cost to buy is only shown to people allowed to see costs.
            'costPrice' => $this->when($user?->canSeeCosts(), $this->cost_price),
            'stockQuantity' => $this->stock_quantity,
            'lowStockThreshold' => $this->lowThreshold(),
            'customThreshold' => $this->low_stock_threshold,
            'reorderQuantity' => $this->reorder_quantity,
            'expiryDate' => $this->nextExpiry()?->toDateString(),
            'expiredQuantity' => $this->expiredQuantity(),
            'availableQuantity' => $this->availableQuantity(),
            'batchCount' => $this->liveBatches->count(),
            'isLow' => $this->isLow(),
            'isOut' => $this->isOut(),
            'expiresSoon' => $this->expiresSoon(),
            'isDispensable' => $this->is_dispensable,
            'isActive' => $this->is_active,
            'defaultVendorId' => $this->default_vendor_id,
            'vendor' => $this->whenLoaded('vendor', fn () => $this->vendor?->name),
        ];
    }
}

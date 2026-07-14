<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'attribute_name',
        'attribute_value',
        'price_adjustment',
        'stock_quantity',
    ];

    protected $casts = [
        'price_adjustment' => 'decimal:2',
        'stock_quantity'   => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Base product price (discount if set) plus this variant's adjustment. */
    public function getEffectivePriceAttribute(): float
    {
        $base = $this->product->discount_price ?? $this->product->base_price;
        return (float) $base + (float) $this->price_adjustment;
    }
}

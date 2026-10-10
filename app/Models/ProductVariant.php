<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'variant_title',
        'attribute_name',
        'attribute_value',
        'price_adjustment',
        'price_override',
        'stock_quantity',
        'track_stock',
        'image_id',
        'sort_order',
    ];

    protected $casts = [
        'price_adjustment' => 'decimal:2',
        'price_override'   => 'decimal:2',
        'stock_quantity'   => 'integer',
        'track_stock'      => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** The gallery image (Spatie Media) assigned to this variant, if any. */
    public function image(): BelongsTo
    {
        return $this->belongsTo(\Spatie\MediaLibrary\MediaCollections\Models\Media::class, 'image_id');
    }

    /** Customer/admin-facing label: variant_title if set, otherwise falls back to SKU. */
    public function getDisplayNameAttribute(): string
    {
        return $this->variant_title ?: $this->sku;
    }

    // ── Stock helpers (mirrors Product's pattern) ──────────────────────────

    public function isInStock(): bool
    {
        if (! $this->track_stock) {
            return true;
        }
        return $this->stock_quantity > 0;
    }

    public function isOutOfStock(): bool
    {
        if (! $this->track_stock) {
            return false;
        }
        return $this->stock_quantity <= 0;
    }

    /**
     * Effective price for this variant:
     * - If an absolute price_override is set, it wins outright (ignores flash/discount/adjustment).
     * - Otherwise: (active flash price, else discount price, else base price) + price_adjustment.
     */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->price_override !== null) {
            return (float) $this->price_override;
        }

        $base = $this->product->isActiveFlashSale() && $this->product->flash_price
            ? $this->product->flash_price
            : ($this->product->discount_price ?? $this->product->base_price);

        return (float) $base + (float) $this->price_adjustment;
    }
}

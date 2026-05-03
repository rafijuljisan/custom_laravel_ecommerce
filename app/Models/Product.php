<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = [];

    protected $casts = [
        'is_active'      => 'boolean',
        'is_featured'    => 'boolean',
        'base_price'     => 'decimal:2',
        'discount_price' => 'decimal:2',
    ];

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(200)
            ->height(200)
            ->sharpen(10);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('products')->singleFile();
    }

    // ── Relationships ──────────────────────────────────────────

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    // ── Accessors ─────────────────────────────────────────────

    /** Returns discount price if set, otherwise base price */
    public function getEffectivePriceAttribute(): string
    {
        return $this->discount_price ?? $this->base_price;
    }

    /** Returns true if product has a discount */
    public function getHasDiscountAttribute(): bool
    {
        return ! is_null($this->discount_price) && $this->discount_price < $this->base_price;
    }

    /** Returns discount percentage */
    public function getDiscountPercentageAttribute(): int
    {
        if (! $this->has_discount) return 0;
        return (int) round((($this->base_price - $this->discount_price) / $this->base_price) * 100);
    }
}

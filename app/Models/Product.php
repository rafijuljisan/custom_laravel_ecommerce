<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;
    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'base_price',
        'discount_price',
        'short_description',
        'description',
        'is_active',
        'is_featured',
        'has_landing_page',
        'stock_quantity',
        'low_stock_threshold',
        'track_stock',
        'flash_price',
        'flash_starts_at',
        'flash_ends_at',
        'is_flash_sale',
        'is_free_shipping',
        'weight_grams',
        'status',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
        'campaign_video_url',
    ];

    protected $casts = [
        'is_active'           => 'boolean',
        'is_featured'         => 'boolean',
        'has_landing_page' => 'boolean',
        'base_price'          => 'float',
        'discount_price'      => 'float',
        'stock_quantity'      => 'integer',
        'low_stock_threshold' => 'integer',
        'track_stock'         => 'boolean',
        'flash_price' => 'float',
        'flash_starts_at'     => 'datetime',
        'flash_ends_at'       => 'datetime',
        'is_flash_sale'       => 'boolean',
        'is_free_shipping'    => 'boolean',
        'weight_grams'        => 'integer',
        'status'              => 'string',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Secondary/additional categories (category_id remains the primary one). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    /** All category IDs this product belongs to, primary first. */
    public function getAllCategoryIdsAttribute(): array
    {
        return collect([$this->category_id])
            ->merge($this->categories->pluck('id'))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ProductFaq::class)->orderBy('sort_order');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    public function scopeDraft($query)   { return $query->where('status', 'draft'); }
    public function scopePublished($query) { return $query->where('status', 'published'); }
    public function scopeArchived($query)  { return $query->where('status', 'archived'); }
    public function scopeActiveFlashSale($query)
    {
        return $query->where('is_flash_sale', true)
                    ->where('flash_starts_at', '<=', now())
                    ->where('flash_ends_at', '>=', now());
    }

    public function isActiveFlashSale(): bool
    {
        return $this->is_flash_sale
            && $this->flash_starts_at?->isPast()
            && $this->flash_ends_at?->isFuture();
    }
    public function getEffectivePriceAttribute(): float
    {
        if ($this->isActiveFlashSale() && $this->flash_price) {
            return $this->flash_price;
        }
        return $this->discount_price ?? $this->base_price;
    }
    /** Multiple gallery images, ordered by sort_order. */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /** Approved public reviews. */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }

    // ── Accessors / Computed ──────────────────────────────────────────────────

    /** Selling price: discount if set, otherwise base. */
    public function getSellingPriceAttribute(): float
    {
        return $this->discount_price ?? $this->base_price;
    }

    /** Discount percentage for badge display. */
    public function getDiscountPercentAttribute(): int
    {
        if (!$this->discount_price || $this->base_price == 0) return 0;
        return (int) round((($this->base_price - $this->discount_price) / $this->base_price) * 100);
    }

    /** Primary gallery image URL (falls back to first image). */
    public function getPrimaryImageUrlAttribute(): ?string
    {
        // Try Spatie media first
        $media = $this->getMedia('images');
        if ($media->isNotEmpty()) {
            $primary = $media->first(fn($m) => $m->getCustomProperty('is_primary', false))
                    ?? $media->first();
            return $primary?->getUrl('thumb') ?? $primary?->getUrl();
        }

        // Fallback to old ProductImage table
        $img = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        return $img?->url;
    }

    /** Average star rating (approved reviews only). */
    public function getAverageRatingAttribute(): float
    {
        $approved = $this->reviews->where('is_approved', true);
        if ($approved->isEmpty()) return 0.0;
        return round($approved->avg('rating'), 1);
    }

    /** Count of approved reviews. */
    public function getReviewCountAttribute(): int
    {
        return $this->reviews->where('is_approved', true)->count();
    }

    // ── Stock helpers ─────────────────────────────────────────────────────────

    public function isInStock(): bool
    {
        if (! $this->track_stock) {
            return true;
        }
        return $this->stock_quantity > 0;
    }

    public function isLowStock(): bool
    {
        if (! $this->track_stock) {
            return false;
        }
        return $this->stock_quantity > 0 && $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        if (! $this->track_stock) {
            return false;
        }
        return $this->stock_quantity <= 0;
    }
        /** True when the product has at least one variant (uses the eager-loaded relation if present). */
    public function hasVariants(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->isNotEmpty()
            : $this->variants()->exists();
    }
    protected static function booted()
    {
        static::saved(function ($product) {
            \Illuminate\Support\Facades\Cache::forget("landing_page:{$product->slug}");
        });
    }
    /**
     * Lowest / highest purchasable price across variants.
     *
     * Returns null when the product has no variants or every variant costs the
     * same, so callers can fall back to the normal single-price display.
     *
     * Variant price = price_override (if set) or effective_price + price_adjustment.
     *
     * Usage: $product->price_range  // ['min' => 500.0, 'max' => 800.0] | null
     */
    public function getPriceRangeAttribute(): ?array
    {
        $variants = $this->variants; // uses the eager-loaded relation when available

        if ($variants->isEmpty()) {
            return null;
        }

        $base = (float) $this->effective_price;

        $prices = $variants->map(function ($variant) use ($base) {
            $price = $variant->price_override !== null
                ? (float) $variant->price_override
                : $base + (float) $variant->price_adjustment;

            return max(0.0, $price);
        });

        $min = $prices->min();
        $max = $prices->max();

        if (abs($max - $min) < 0.005) {
            return null;
        }

        return ['min' => $min, 'max' => $max];
    }
    /**
     * YouTube video ID extracted from campaign_video_url.
     * Accepts watch?v=, youtu.be/, shorts/, embed/, live/ links, or a bare 11-char ID.
     * Returns null when empty or not a recognisable YouTube link.
     */
    public function getCampaignVideoIdAttribute(): ?string
    {
        $url = trim((string) $this->campaign_video_url);

        if ($url === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
            return $url;
        }

        if (preg_match(
            '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/|v/))([A-Za-z0-9_-]{11})~',
            $url,
            $m
        )) {
            return $m[1];
        }

        return null;
    }

    /** Only these collections exist besides the (unregistered) default "images" one. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('social_proof')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Social proof screenshots for landing pages, in admin-defined order.
     * Returns [['url' => ...], ...]. Empty collection when none are uploaded.
     */
    public function socialProofItems(): \Illuminate\Support\Collection
    {
        return $this->getMedia('social_proof')
            ->map(fn ($media) => [
                'url' => \App\Services\SocialProofImage::url($media),
            ])
            ->values();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'sku', 'price', 'stock', 'status', 'category_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('product');
    }
    public function registerMediaConversions(?Media $media = null): void
    {
        // Social proof screenshots get their own lightweight conversions and skip
        // the gallery ones (webp / thumb / card), which would crop and waste disk.
        if ($media?->collection_name === 'social_proof') {
            $this->addMediaConversion('proof')
                ->format('webp')
                ->width(900)
                ->quality(85)
                ->nonQueued();

            $this->addMediaConversion('proof_thumb')
                ->format('webp')
                ->width(320)
                ->quality(78)
                ->nonQueued();

            return;
        }
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(85)
            ->nonQueued();

        $this->addMediaConversion('thumb')
            ->format('webp')
            ->width(400)
            ->height(400)
            ->quality(80)
            ->nonQueued();

        $this->addMediaConversion('card')
            ->format('webp')
            ->width(800)
            ->height(800)
            ->quality(82)
            ->nonQueued();
    }
}

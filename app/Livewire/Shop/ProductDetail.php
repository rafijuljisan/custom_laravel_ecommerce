<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Services\RecentlyViewedService;
use App\Models\Wishlist;
use App\Models\User;
use App\Models\Setting;
use App\Models\ShippingZone;
use Livewire\WithFileUploads;

class ProductDetail extends Component
{
    use WithFileUploads;
    public Product $product;
    public ?int $selectedVariantId = null;
    public int $quantity = 1;

    /**
     * Re-entry guard against double-click/double-tap firing addToCart()
     * or buyNow() twice before the button's wire:loading disabled state
     * reaches the DOM — without this, a fast double click can dispatch two
     * Livewire requests that both run to completion, each generating its
     * own AddToCart event_id (visible as duplicate "Add to cart" events in
     * Meta Test Events with different Event IDs but the same timestamp).
     */
    public bool $isAddingToCart = false;

    /** Bangla prompt shown when a variant product is bought without choosing a variant. */
    public string $variantError = '';

    // Gallery
    public int $activeImageIndex = 0;

    // Review form
    public bool $showReviewForm = false;

    #[Rule(['reviewImages' => 'max:5', 'reviewImages.*' => 'image|max:5120'])]
    public $reviewImages = [];

    #[Rule('required|string|max:100')]
    public string $reviewName = '';

    #[Rule('nullable|email|max:150')]
    public string $reviewEmail = '';

    #[Rule('required|integer|min:1|max:5')]
    public int $reviewRating = 5;

    #[Rule('nullable|string|max:150')]
    public string $reviewTitle = '';

    #[Rule('nullable|string|max:2000')]
    public string $reviewBody = '';

    // ── Mount ─────────────────────────────────────────────────────────────────

    public function mount(string $slug): void
    {
        $this->product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'variants.image', 'attributes', 'tags', 'images', 'faqs', 'approvedReviews.user'])
            ->firstOrFail();

        // Intentionally no auto-selected variant: the page opens on the variant
        // price range and the customer has to choose one before buying.

        // Record in recently viewed
        app(RecentlyViewedService::class)->push($this->product->id);
        \App\Services\AnalyticsService::trackViewContent($this->product);

        // Pre-fill review name if user is logged in
        if (auth()->check()) {
            $this->reviewName  = auth()->user()->name;
            $this->reviewEmail = auth()->user()->email;
        }
    }

    // ── Gallery ───────────────────────────────────────────────────────────────

    public function setActiveImage(int $index): void
    {
        $this->activeImageIndex = $index;
    }

    // ── Variants ──────────────────────────────────────────────────────────────

    public function selectVariant(int $variantId): void
    {
        $this->selectedVariantId = $variantId;
        $this->variantError      = '';

        // If this variant has its own gallery image, tell the frontend which
        // slide index to jump to so the main image + thumbnail highlight sync up.
        $variant = $this->product->variants->firstWhere('id', $variantId);
        if ($variant && $variant->image_id) {
            $index = $this->product->getMedia('images')->search(
                fn ($media) => $media->id === $variant->image_id
            );

            if ($index !== false) {
                $this->dispatch('variant-image-selected', index: $index);
            }
        }
    }

    // ── Quantity ──────────────────────────────────────────────────────────────

    /**
     * True (and sets the Bangla error) when this product has variants but none is
     * selected. Callers must stop; the browser is told to scroll to the picker.
     */
    private function variantSelectionMissing(): bool
    {
        if ($this->selectedVariantId || $this->product->variants->isEmpty()) {
            $this->variantError = '';
            return false;
        }

        $names = $this->product->variants
            ->pluck('attribute_name')
            ->filter()
            ->unique()
            ->implode(' / ');

        $label = $names !== '' ? $names : 'ভ্যারিয়েন্ট';

        $this->variantError = "অনুগ্রহ করে {$label}-এর যেকোনো একটি নির্বাচন করুন।";
        $this->dispatch('variant-required');

        return true;
    }

    public function incrementQty(): void { $this->quantity++; }

    public function decrementQty(): void
    {
        if ($this->quantity > 1) $this->quantity--;
    }

    // ── Cart ──────────────────────────────────────────────────────────────────

    public function addToCart(?int $productId = null): void
    {
        // Called with no args from the main product panel (uses selected variant + quantity),
        // or with a productId from a reused product-card partial (Related / Recently Viewed).
        if ($productId !== null && $productId !== $this->product->id) {
            $this->addToCartForProduct($productId);
            return;
        }

        // Re-entry guard — see $isAddingToCart doc comment above.
        if ($this->variantSelectionMissing()) {
            return;
        }

        if ($this->isAddingToCart) {
            return;
        }
        $this->isAddingToCart = true;

        app(CartService::class)->add($this->product->id, $this->quantity, $this->selectedVariantId);
        AnalyticsService::trackAddToCart($this->product, $this->quantity);

        $this->dispatch('cart-updated',
            productId: $this->product->id,
            name: $this->product->name,
            price: $this->effectivePrice,
            quantity: $this->quantity,
            currency: 'BDT'
        );

        session()->flash('cart_success', 'Added to cart!');

        $this->isAddingToCart = false;
    }

    public function buyNow(?int $productId = null)
    {
        if ($productId !== null && $productId !== $this->product->id) {
            return $this->buyNowForProduct($productId);
        }

        // Re-entry guard — see $isAddingToCart doc comment above. buyNow()
        // redirects on success, so this mainly protects against a double
        // click firing both requests before the first one's redirect lands.
        if ($this->variantSelectionMissing()) {
            return null;
        }

        if ($this->isAddingToCart) {
            return null;
        }
        $this->isAddingToCart = true;

        app(CartService::class)->add($this->product->id, $this->quantity, $this->selectedVariantId);
        AnalyticsService::trackAddToCart($this->product, $this->quantity);

        $this->dispatch('cart-updated',
            productId: $this->product->id,
            name: $this->product->name,
            price: $this->effectivePrice,
            quantity: $this->quantity,
            currency: 'BDT'
        );

        if (! $this->fullCheckoutEnabled()) {
            // Quick-checkout-only mode: open the drawer instead of redirecting.
            $this->isAddingToCart = false;
            $this->dispatch('buy-now-clicked');

            return null;
        }

        return redirect()->route('cart');
    }

    private function fullCheckoutEnabled(): bool
    {
        return (bool) (int) Setting::get('full_checkout_enabled', '1');
    }

    /**
     * Add-to-cart for a product card rendered elsewhere on this page
     * (Related Products / Recently Viewed), which is not the main product.
     */
    private function addToCartForProduct(int $productId): void
    {
        $product = Product::findOrFail($productId);

        if ($product->isOutOfStock()) {
            session()->flash('cart_error', 'This product is out of stock.');
            return;
        }

        if ($product->hasVariants()) {
            $this->dispatch('open-variant-picker', productId: $product->id, mode: 'cart');
            return;
        }

        app(CartService::class)->add($productId, 1, null);
        AnalyticsService::trackAddToCart($product, 1);

        $this->dispatch('cart-updated',
            productId: $productId,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT'
        );

        session()->flash('cart_success', 'Added to cart!');
    }

    /**
     * Buy-now for a product card rendered elsewhere on this page
     * (Related Products / Recently Viewed), which is not the main product.
     */
    private function buyNowForProduct(int $productId)
    {
        $product = Product::findOrFail($productId);

        if ($product->isOutOfStock()) {
            session()->flash('cart_error', 'This product is out of stock.');
            return null;
        }

        if ($product->hasVariants()) {
            $this->dispatch('open-variant-picker', productId: $product->id, mode: 'buy');
            return null;
        }

        app(CartService::class)->add($productId, 1, null);
        AnalyticsService::trackAddToCart($product, 1);

        $this->dispatch('cart-updated',
            productId: $productId,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT'
        );

        if (! $this->fullCheckoutEnabled()) {
            $this->dispatch('buy-now-clicked');

            return null;
        }

        return redirect()->route('cart');
    }

    // ── Reviews ───────────────────────────────────────────────────────────────

    public function toggleReviewForm(): void
    {
        $this->showReviewForm = !$this->showReviewForm;
    }

    public function submitReview(): void
    {
        $this->validate([
            'reviewName'   => 'required|string|max:100',
            'reviewEmail'  => 'nullable|email|max:150',
            'reviewRating' => 'required|integer|min:1|max:5',
            'reviewTitle'  => 'nullable|string|max:150',
            'reviewBody'   => 'nullable|string|max:2000',
        ]);

        // <-- Capture the created review in a variable $review -->
        $review = ProductReview::create([
            'product_id'           => $this->product->id,
            'user_id'              => auth()->id(),
            'reviewer_name'        => $this->reviewName,
            'reviewer_email'       => $this->reviewEmail,
            'rating'               => $this->reviewRating,
            'title'                => $this->reviewTitle,
            'body'                 => $this->reviewBody,
            'is_approved'          => false,
            'is_verified_purchase' => $this->checkVerifiedPurchase(),
        ]);

        // <-- ADD THIS BLOCK to process gallery images -->
        if (!empty($this->reviewImages)) {
            foreach ($this->reviewImages as $image) {
                $review->addMedia($image->getRealPath())
                       ->usingName($image->getClientOriginalName())
                       ->toMediaCollection('review_gallery');
            }
        }

        // <-- ADD 'reviewImages' to the reset array -->
        $this->reset(['reviewRating', 'reviewTitle', 'reviewBody', 'reviewImages']);
        $this->showReviewForm = false;
        session()->flash('review_submitted', 'Thank you! Your review is pending approval.');
    }

    private function checkVerifiedPurchase(): bool
    {
        if (!auth()->check()) return false;
        // Extend with your Order model: return Order::where('user_id', auth()->id())->whereHas('items', fn($q) => $q->where('product_id', $this->product->id))->exists();
        return false;
    }

    // ── Computed Properties ───────────────────────────────────────────────────

    public function getSelectedVariantProperty()
    {
        if (!$this->selectedVariantId) return null;
        return $this->product->variants->firstWhere('id', $this->selectedVariantId);
    }

    public function getEffectivePriceProperty(): float
    {
        // 1. Variant selected — its own effective_price accessor already layers
        //    override → flash → discount → base + adjustment, in the right order.
        if ($this->selectedVariantId) {
            $variant = $this->product->variants->firstWhere('id', $this->selectedVariantId);
            if ($variant) {
                return $variant->effective_price;
            }
        }

        // 2. Flash sale (no variant selected)
        if ($this->product->isActiveFlashSale() && $this->product->flash_price) {
            return (float) $this->product->flash_price;
        }

        // 3. Regular discount
        if ($this->product->discount_price) {
            return (float) $this->product->discount_price;
        }

        // 4. Base price fallback
        return (float) $this->product->base_price;
    }

    public function toggleWishlist(): void
    {
        if (! auth()->check()) {
            redirect()->route('login');
            return;
        }

        $exists = \App\Models\Wishlist::where('user_id', auth()->id())
            ->where('product_id', $this->product->id)->exists();

        if ($exists) {
            \App\Models\Wishlist::where('user_id', auth()->id())
                ->where('product_id', $this->product->id)->delete();
        } else {
            \App\Models\Wishlist::create([
                'user_id'    => auth()->id(),
                'product_id' => $this->product->id,
            ]);
        }
    }
    public function getIsWishlistedProperty(): bool
    {
        if (! auth()->check()) return false;

        return \App\Models\Wishlist::where('user_id', auth()->id())
            ->where('product_id', $this->product->id)
            ->exists();
    }
    public function getRecentlyViewedProperty()
    {
        $ids = app(RecentlyViewedService::class)
            ->get(exclude: $this->product->id, limit: 6)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return collect();
        }

        // Re-fetch with the eager loads / aggregates product-card.blade.php requires,
        // preserving the original recency order.
        return Product::with(['images', 'category', 'reviews', 'variants'])
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids->all()))
            ->values();
    }

    // ── Render ────────────────────────────────────────────────────────────────

    /**
     * Extra data used only by the Ocean Caravan product page.
     * Returns [] for every other theme so they run no additional queries.
     */
    private function caravanData(): array
    {
        if (Setting::get('store_theme', 'indigo') !== 'caravan') {
            return [];
        }

        return [
            // `is_active ?? true` keeps this working whether or not the column exists.
            'zones' => ShippingZone::orderBy('base_charge')
                ->get()
                ->filter(fn ($zone) => $zone->is_active ?? true)
                ->values(),
            'freeShippingAbove' => (float) Setting::get('free_shipping_above', 0),
        ];
    }

    public function render()
    {
        $related = Product::where('category_id', $this->product->category_id)
            ->where('id', '!=', $this->product->id)
            ->where('is_active', true)
            ->with(['images', 'category', 'reviews', 'variants'])
            ->take(5)
            ->get();

        // Rating breakdown
        $reviews = $this->product->approvedReviews;
        $ratingBreakdown = collect(range(5, 1))->mapWithKeys(fn($star) => [
            $star => $reviews->where('rating', $star)->count(),
        ]);

        $seo = \App\Services\SeoService::forProduct($this->product);
        $seo['schemas'] = [
            \App\Services\SeoService::schemaProduct($this->product),
            \App\Services\SeoService::schemaBreadcrumb(array_filter([
                ['name' => 'Home', 'url' => route('home')],
                $this->product->category ? ['name' => $this->product->category->name, 'url' => route('category', $this->product->category->slug)] : null,
                ['name' => $this->product->name, 'url' => route('product.detail', $this->product->slug)],
            ])),
        ];

       return view('livewire.shop.product-detail', [
            ...compact('related', 'ratingBreakdown'),
            'whatsappNumber' => \App\Models\Setting::get('whatsapp', ''),
            'storePhone'     => \App\Models\Setting::get('store_phone', ''),
            'effectivePrice' => $this->effectivePrice,
            'isWishlisted'   => $this->isWishlisted,
            'reviewRating'   => $this->reviewRating,
            'recentlyViewed' => $this->recentlyViewed,
            ...$this->caravanData(),
        ])->layout('components.layouts.shop', ['seo' => $seo]);
    }
}

{{--
    Ocean Caravan product card.
    Included from livewire/shop/partials/product-card.blade.php, so it inherits that
    partial's scope: $product, $thumb, $thumbWebp, $imageCount, $flashPct.
    Same Livewire actions as the classic card: addToCart(id) / buyNow(id).
--}}
@php
    $cvOut      = $product->isOutOfStock();
    $cvFlash    = $product->isActiveFlashSale();
    $cvDiscount = ! $cvFlash && $product->discount_price && $product->discount_price < $product->base_price;
    $cvMoney    = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
    $cvRange       = $product->price_range; // ['min' => x, 'max' => y] or null
    $cvHasVariants = $product->hasVariants();
@endphp

<article class="cv-card">

    <a href="{{ route('product.detail', $product->slug) }}" class="cv-im {{ $thumb ? '' : 'cv-noimg' }}">
        @if ($thumb)
            <picture>
                @if ($thumbWebp ?? null)
                    <source type="image/webp" srcset="{{ $thumbWebp }}">
                @endif
                <img src="{{ $thumb }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
            </picture>
        @endif

        {{-- One badge, priority: flash → discount → featured --}}
        @if ($cvFlash)
            <span class="cv-bd">⚡ {{ $flashPct }}% OFF</span>
        @elseif ($cvDiscount && ($product->discount_percent ?? 0) > 0)
            <span class="cv-bd">−{{ $product->discount_percent }}%</span>
        @elseif ($product->is_featured)
            <span class="cv-bd cv-bd-feat">★ Featured</span>
        @endif

        @if ($cvOut)
            <span class="cv-stock">Sold out</span>
        @elseif ($product->isLowStock())
            <span class="cv-stock cv-stock-low">Only {{ $product->stock_quantity }} left</span>
        @endif
    </a>

    <div class="cv-cb">
        @if (! empty($product->category))
            <span class="cv-cat">{{ $product->category->name }}</span>
        @endif

        <a href="{{ route('product.detail', $product->slug) }}" class="cv-name">{{ $product->name }}</a>

        @if (! empty($product->review_count) && $product->review_count > 0)
            <div class="cv-st">★ {{ number_format($product->average_rating ?? 0, 1) }} <i>({{ $product->review_count }})</i></div>
        @endif

        <div class="cv-pr">
            @if ($cvRange)
                <b class="{{ $cvFlash ? 'cv-flash-price' : '' }}">{{ $cvMoney($cvRange['min']) }} – {{ $cvMoney($cvRange['max']) }}</b>
            @else
                <b class="{{ $cvFlash ? 'cv-flash-price' : '' }}">{{ $cvMoney($product->effective_price) }}</b>
                @if ($cvFlash || $cvDiscount)
                    <s>{{ $cvMoney($product->base_price) }}</s>
                @endif
            @endif
        </div>

        <div class="cv-ca">
            <button type="button" class="a"
                    @if ($cvHasVariants)
                        wire:click="$dispatch('open-variant-picker', { productId: {{ $product->id }}, mode: 'cart' })"
                    @else
                        wire:click="addToCart({{ $product->id }})"
                    @endif
                    wire:loading.attr="disabled"
                    wire:target="addToCart({{ $product->id }})"
                    @if ($cvOut) disabled @endif>
                <span wire:loading.remove wire:target="addToCart({{ $product->id }})">Add to cart</span>
                <span wire:loading wire:target="addToCart({{ $product->id }})">Adding…</span>
            </button>

            <button type="button" class="o"
                    wire:click="buyNow({{ $product->id }})"
                    wire:loading.attr="disabled"
                    wire:target="buyNow({{ $product->id }})"
                    @if ($cvOut) disabled @endif>
                <span wire:loading.remove wire:target="buyNow({{ $product->id }})">Order now</span>
                <span wire:loading wire:target="buyNow({{ $product->id }})">Adding…</span>
            </button>
        </div>
    </div>

    @if ($cvOut)
        <div class="cv-soldout"></div>
    @endif
</article>

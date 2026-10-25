{{--
    Ocean Caravan product card.
    Included from livewire/shop/partials/product-card.blade.php, so it inherits that
    partial's scope: $product, $thumb, $thumbWebp, $imageCount, $flashPct,
    $hasVariants, $variantRows, $variantLabel, $cardOut, $pickerData.
    Add to cart / Order now call addToCart(id, variantId) / buyNow(id, variantId).
--}}
@php
    $cvOut      = $cardOut;
    $cvFlash    = $product->isActiveFlashSale();
    $cvDiscount = ! $cvFlash && $product->discount_price && $product->discount_price < $product->base_price;
    $cvMoney    = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
    $cvRange       = $product->price_range; // ['min' => x, 'max' => y] or null
    $cvHasVariants = $hasVariants;
@endphp

<article class="cv-card" x-data="{{ $pickerData }}">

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
        @elseif (! $cvHasVariants && $product->isLowStock())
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

        {{-- Variant chips --}}
        @if ($cvHasVariants)
            <div class="cv-vs" :class="{ 'shake': shake }">
                <div class="cv-vr" role="radiogroup" aria-label="{{ $variantLabel }}">
                    @foreach ($variantRows as $v)
                        <button type="button" role="radio"
                                class="cv-vc {{ $v['out'] ? 'out' : '' }}"
                                :class="{ 'on': sel === {{ $v['id'] }} }"
                                :aria-checked="(sel === {{ $v['id'] }}).toString()"
                                @if ($v['out']) disabled @endif
                                @click="pick({{ $v['id'] }})">{{ $v['label'] }}</button>
                    @endforeach
                </div>
                <p class="cv-verr" role="alert" x-show="err" x-cloak style="display:none" x-text="err"></p>
                @error('variant_' . $product->id)
                    <p class="cv-verr" role="alert" x-show="!err">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Selected variant price --}}
        <div class="cv-pr" x-show="cur" x-cloak style="display:none">
            <b class="{{ $cvFlash ? 'cv-flash-price' : '' }}" x-text="cur ? money(cur.price) : ''"></b>
        </div>

        <div class="cv-pr" x-show="!cur">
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
                    @click="run('cart')"
                    :disabled="{{ $cvOut ? 'true' : 'busy !== null' }}">
                <span x-show="busy !== 'cart'">Add to cart</span>
                <span x-show="busy === 'cart'" x-cloak style="display:none">Adding…</span>
            </button>

            <button type="button" class="o"
                    @click="run('buy')"
                    :disabled="{{ $cvOut ? 'true' : 'busy !== null' }}">
                <span x-show="busy !== 'buy'">Order now</span>
                <span x-show="busy === 'buy'" x-cloak style="display:none">Adding…</span>
            </button>
        </div>
    </div>

    @if ($cvOut)
        <div class="cv-soldout"></div>
    @endif
</article>

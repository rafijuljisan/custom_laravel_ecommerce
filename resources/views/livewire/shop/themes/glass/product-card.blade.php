{{--
    Glass product card.
    Included from livewire/shop/partials/product-card.blade.php, so it inherits that
    partial's scope: $product, $thumb, $thumbWebp, $imageCount, $flashPct,
    $hasVariants, $variantRows, $variantLabel, $cardOut, $pickerData.
    Add to cart / Order now call addToCart(id, variantId) / buyNow(id, variantId).
--}}
@php
    $glOut      = $cardOut;
    $glFlash    = $product->isActiveFlashSale();
    $glDiscount = ! $glFlash && $product->discount_price && $product->discount_price < $product->base_price;
    $glMoney    = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
    $glRange    = $product->price_range; // ['min' => x, 'max' => y] or null
@endphp

<article class="gl-card" x-data="{{ $pickerData }}">

    <a href="{{ route('product.detail', $product->slug) }}" class="gl-im gl-shine {{ $thumb ? '' : 'gl-noimg' }}">
        @if ($thumb)
            <picture>
                @if ($thumbWebp ?? null)
                    <source type="image/webp" srcset="{{ $thumbWebp }}">
                @endif
                <img src="{{ $thumb }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
            </picture>
        @endif

        {{-- One badge, priority: flash → discount → featured --}}
        @if ($glFlash)
            <span class="gl-bd">⚡ {{ $flashPct }}% OFF</span>
        @elseif ($glDiscount && ($product->discount_percent ?? 0) > 0)
            <span class="gl-bd">−{{ $product->discount_percent }}%</span>
        @elseif ($product->is_featured)
            <span class="gl-bd gl-bd-feat">★ Featured</span>
        @endif

        @if ($glOut)
            <span class="gl-stock">Sold out</span>
        @elseif (! $hasVariants && $product->isLowStock())
            <span class="gl-stock gl-stock-low">Only {{ $product->stock_quantity }} left</span>
        @endif
    </a>

    <div class="gl-cb">
        @if (! empty($product->category))
            <span class="gl-cat">{{ $product->category->name }}</span>
        @endif

        <a href="{{ route('product.detail', $product->slug) }}" class="gl-name">{{ $product->name }}</a>

        @if (! empty($product->review_count) && $product->review_count > 0)
            <div class="gl-st">★ {{ number_format($product->average_rating ?? 0, 1) }} <i>({{ $product->review_count }})</i></div>
        @endif

        {{-- Variant chips --}}
        @if ($hasVariants)
            <div class="gl-vs" :class="{ 'shake': shake }">
                <div class="gl-vr" role="radiogroup" aria-label="{{ $variantLabel }}">
                    @foreach ($variantRows as $v)
                        <button type="button" role="radio"
                                class="gl-vc {{ $v['out'] ? 'out' : '' }}"
                                :class="{ 'on': sel === {{ $v['id'] }} }"
                                :aria-checked="(sel === {{ $v['id'] }}).toString()"
                                @if ($v['out']) disabled @endif
                                @click="pick({{ $v['id'] }})">{{ $v['label'] }}</button>
                    @endforeach
                </div>
                <p class="gl-verr" role="alert" x-show="err" x-cloak style="display:none" x-text="err"></p>
                @error('variant_' . $product->id)
                    <p class="gl-verr" role="alert" x-show="!err">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Selected variant price --}}
        <div class="gl-pr" x-show="cur" x-cloak style="display:none">
            <b class="{{ $glFlash ? 'gl-hotp' : '' }}" x-text="cur ? money(cur.price) : ''"></b>
        </div>

        <div class="gl-pr" x-show="!cur">
            @if ($glRange)
                <b class="{{ $glFlash ? 'gl-hotp' : '' }}">{{ $glMoney($glRange['min']) }} – {{ $glMoney($glRange['max']) }}</b>
            @else
                <b class="{{ $glFlash ? 'gl-hotp' : '' }}">{{ $glMoney($product->effective_price) }}</b>
                @if ($glFlash || $glDiscount)
                    <s>{{ $glMoney($product->base_price) }}</s>
                @endif
            @endif
        </div>

        <div class="gl-ca">
            <button type="button" class="a"
                    @click="run('cart')"
                    :disabled="{{ $glOut ? 'true' : 'busy !== null' }}">
                <span x-show="busy !== 'cart'">Add to cart</span>
                <span x-show="busy === 'cart'" x-cloak style="display:none">Adding…</span>
            </button>

            <button type="button" class="o gl-shine"
                    @click="run('buy')"
                    :disabled="{{ $glOut ? 'true' : 'busy !== null' }}">
                <span x-show="busy !== 'buy'">Order now</span>
                <span x-show="busy === 'buy'" x-cloak style="display:none">Adding…</span>
            </button>
        </div>
    </div>

    @if ($glOut)
        <div class="gl-soldout"></div>
    @endif
</article>

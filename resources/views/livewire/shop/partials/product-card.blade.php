{{--
    Partial: livewire/shop/partials/product-card.blade.php
    Required eager-loads: 'images', 'category'
    Optional (for ratings):  withAvg('reviews','rating'), withCount('reviews as review_count')
--}}
@php
    // Drives glass vs. solid-white card styling — same setting the layout
    // (components/layouts/shop.blade.php) uses for the Ocean Glass theme.
    $theme   = \App\Models\Setting::get('store_theme', 'indigo');
    $isOcean = $theme === 'ocean';

    // Try Spatie Media Library first (has WebP conversions)
    $mediaImages = $product->getMedia('images');
    if ($mediaImages->isNotEmpty()) {
        $primaryMedia = $mediaImages->first(fn($m) => $m->getCustomProperty('is_primary', false))
                        ?? $mediaImages->first();
        // Only use conversions that actually exist on disk; otherwise fall back to the original.
        $thumb     = $primaryMedia->hasGeneratedConversion('thumb')
                        ? $primaryMedia->getUrl('thumb')
                        : $primaryMedia->getUrl();
        $thumbWebp = $primaryMedia->hasGeneratedConversion('webp')
                        ? $primaryMedia->getUrl('webp')
                        : null;
        $imageCount = $mediaImages->count();
    } else {
        // Fallback to old ProductImage table
        $primaryImg = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
        $thumb      = $primaryImg?->url;
        $thumbWebp  = null;
        $imageCount = $product->images->count();
    }

    $flashPct = ($product->isActiveFlashSale() && $product->base_price > 0)
        ? (int) round((($product->base_price - $product->flash_price) / $product->base_price) * 100)
        : 0;

    $priceRange  = $product->price_range; // ['min' => x, 'max' => y] or null
    $hasVariants = $product->hasVariants();

    // ── Variant picker data (shared with the Caravan card) ─────────────────
    $variantRows    = collect();
    $variantLabel   = 'অপশন';
    $allVariantsOut = false;

    if ($hasVariants) {
        // Mirrors CartService::add(): flash price wins, else variant price.
        $flashUnit = ($product->isActiveFlashSale() && $product->flash_price)
            ? (float) $product->flash_price : null;
        $baseNow   = (float) ($product->discount_price ?? $product->base_price);

        $variantRows = $product->variants->map(fn ($v) => [
            'id'    => $v->id,
            'label' => $v->variant_title ?: ($v->attribute_value ?: $v->sku),
            'price' => $flashUnit ?? ($v->price_override !== null
                            ? (float) $v->price_override
                            : $baseNow + (float) $v->price_adjustment),
            'out'   => $v->isOutOfStock(),
        ])->values();

        $variantLabel   = $product->variants->first()->attribute_name ?: 'অপশন';
        $allVariantsOut = $variantRows->every(fn ($r) => $r['out']);
    }

    // Variant products are "sold out" only when every variant is out.
    $cardOut = $hasVariants ? $allVariantsOut : $product->isOutOfStock();

    // Alpine component state, shared by both themes.
    $pickerData = str_replace(
        ['__VARIANTS__', '__LABEL__', '__PID__'],
        [(string) \Illuminate\Support\Js::from($variantRows), (string) \Illuminate\Support\Js::from($variantLabel), $product->id],
        <<<'JS'
{
    variants: __VARIANTS__,
    label: __LABEL__,
    sel: null, err: '', shake: false, busy: null,
    get cur() { return this.variants.find(v => v.id === this.sel) || null },
    money(n) { return '৳' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }) },
    pick(id) { this.sel = this.sel === id ? null : id; this.err = '' },
    need() {
        if (!this.variants.length || this.sel) return false;
        this.err = 'যে কোন ' + this.label + ' সিলেক্ট করুন';
        this.shake = false;
        this.$nextTick(() => { this.shake = true; setTimeout(() => this.shake = false, 500) });
        return true;
    },
    async run(kind) {
        if (this.busy || this.need()) return;
        this.busy = kind;
        try { await this.$wire[kind === 'cart' ? 'addToCart' : 'buyNow'](__PID__, this.sel) }
        finally { this.busy = null }
    }
}
JS
    );

    // Shared helpers
    $hasDiscount = $product->discount_price && $product->discount_price < $product->base_price;
    $priceColor  = $product->isActiveFlashSale() ? 'text-red-600' : 'text-primary-600';
    $oldPrice    = $isOcean ? 'text-white/50' : 'text-gray-400';
@endphp

@if ($theme === 'caravan')
    @include('livewire.shop.themes.caravan.product-card')
@elseif ($theme === 'glass')
    @include('livewire.shop.themes.glass.product-card')
@else
@once
<style>
    @keyframes vp-shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-5px)} 40%{transform:translateX(5px)} 60%{transform:translateX(-4px)} 80%{transform:translateX(4px)} }
    .vp-shake { animation: vp-shake .45s ease-in-out; }
    @media (prefers-reduced-motion: reduce) { .vp-shake { animation: none; } }
</style>
@endonce

<div x-data="{{ $pickerData }}"
     class="group relative flex h-full flex-col overflow-hidden rounded-md border transition duration-200 hover:shadow-md
            {{ $isOcean ? 'glass-water-subtle' : 'bg-white border-gray-200 hover:border-gray-300' }}">

    {{-- ── Image ──────────────────────────────────────────────────────────── --}}
    <a href="{{ route('product.detail', $product->slug) }}"
       class="relative block aspect-square shrink-0 overflow-hidden {{ $isOcean ? 'bg-white/5' : 'bg-gray-50' }}">

        @if ($thumb)
            <picture>
                @if ($thumbWebp ?? null)
                    <source type="image/webp" srcset="{{ $thumbWebp }}">
                @endif
                <img src="{{ $thumb }}"
                     alt="{{ $product->name }}"
                     loading="lazy"
                     decoding="async"
                     class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
            </picture>
        @else
            <div class="flex h-full w-full items-center justify-center {{ $isOcean ? 'bg-white/5 text-white/30' : 'bg-gray-100 text-gray-300' }}">
                <svg class="h-10 w-10 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        @endif

        {{-- Badge: TOP-LEFT — max 1 badge, priority order --}}
        <div class="absolute left-1.5 top-1.5 z-10">
            @if ($product->isActiveFlashSale())
                <span class="inline-flex items-center gap-0.5 rounded-[3px] bg-red-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                    ⚡ {{ $flashPct }}% OFF
                </span>
            @elseif ($product->discount_price && ($product->discount_percent ?? 0) > 0)
                <span class="inline-flex items-center rounded-[3px] bg-red-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                    −{{ $product->discount_percent }}%
                </span>
            @elseif ($product->is_featured)
                <span class="inline-flex items-center gap-0.5 rounded-[3px] bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold uppercase leading-none text-amber-900">
                    ★ Featured
                </span>
            @endif
        </div>

        {{-- Image count — TOP-RIGHT --}}
        @if ($imageCount > 1)
            <span class="absolute right-1.5 top-1.5 z-10 inline-flex items-center gap-0.5 rounded-[3px] bg-black/40 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                <svg class="h-2.5 w-2.5" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM14 11a1 1 0 011 1v1h1a1 1 0 110 2h-1v1a1 1 0 11-2 0v-1h-1a1 1 0 110-2h1v-1a1 1 0 011-1z"/>
                </svg>
                {{ $imageCount }}
            </span>
        @endif

        {{-- Stock status — BOTTOM STRIP --}}
        @if ($cardOut)
            <div class="absolute inset-x-0 bottom-0 z-10 bg-gray-900/75 py-0.5 text-center text-[10px] font-bold uppercase tracking-widest text-white">
                Sold Out
            </div>
        @elseif (! $hasVariants && $product->isLowStock())
            <div class="absolute inset-x-0 bottom-0 z-10 bg-orange-500/90 py-0.5 text-center text-[10px] font-bold uppercase tracking-wide text-white">
                ● Only {{ $product->stock_quantity }} left
            </div>
        @endif
    </a>

    {{-- ── Info ────────────────────────────────────────────────────────────── --}}
    <div class="flex flex-1 flex-col p-2">

        {{-- Category (+ featured mark when the image badge is already used) --}}
        @if (!empty($product->category) || ($product->is_featured && ($product->isActiveFlashSale() || ($product->discount_price && ($product->discount_percent ?? 0) > 0))))
            <div class="mb-0.5 flex items-center justify-between gap-2">
                @if (!empty($product->category))
                    <p class="truncate text-[10px] font-semibold uppercase tracking-wider text-primary-500 {{ $isOcean ? 'opacity-90' : 'opacity-80' }}">
                        {{ $product->category->name }}
                    </p>
                @endif
                @if ($product->is_featured && ($product->isActiveFlashSale() || ($product->discount_price && ($product->discount_percent ?? 0) > 0)))
                    <span class="shrink-0 text-[9px] font-bold uppercase tracking-wider text-amber-500">★ Featured</span>
                @endif
            </div>
        @endif

        {{-- Name --}}
        <a href="{{ route('product.detail', $product->slug) }}"
           class="line-clamp-2 text-[13px] font-medium leading-snug transition-colors hover:text-primary-600 sm:text-sm
                  {{ $isOcean ? 'text-luminous text-white' : 'text-gray-800' }}">
            {{ $product->name }}
        </a>

        {{-- Star rating --}}
        @if (!empty($product->review_count) && $product->review_count > 0)
             <div class="mt-0.5 flex items-center gap-1">
                <div class="flex items-center">
                    @for ($s = 1; $s <= 5; $s++)
                        <svg class="h-3 w-3 {{ $s <= round($product->average_rating ?? 0) ? 'text-amber-400' : 'text-gray-200' }}"
                             fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endfor
                </div>
                <span class="text-[11px] font-bold text-amber-500">{{ number_format($product->average_rating ?? 0, 1) }}</span>
                <span class="text-[10px] font-medium {{ $isOcean ? 'text-white/50' : 'text-gray-400' }}">({{ $product->review_count }})</span>
            </div>
        @endif

        {{-- Variant chips --}}
        @if ($hasVariants)
            <div class="mt-1" :class="{ 'vp-shake': shake }">
                <div class="flex flex-wrap gap-1" role="radiogroup" aria-label="{{ $variantLabel }}">
                    @foreach ($variantRows as $v)
                        <button type="button" role="radio"
                                @if ($v['out']) disabled @endif
                                @click="pick({{ $v['id'] }})"
                                :aria-checked="(sel === {{ $v['id'] }}).toString()"
                                class="min-h-[26px] rounded-[4px] border px-2 py-0.5 text-[11px] font-semibold transition
                                       {{ $v['out'] ? 'cursor-not-allowed line-through opacity-40' : '' }}"
                                :class="sel === {{ $v['id'] }}
                                    ? 'bg-primary-600 border-primary-600 text-white'
                                    : '{{ $isOcean ? 'border-white/25 text-white/80 hover:border-white/60' : 'border-gray-200 text-gray-600 hover:border-primary-400' }}'">
                            {{ $v['label'] }}
                        </button>
                    @endforeach
                </div>
                <p x-show="err" x-cloak style="display:none" x-text="err" role="alert"
                   class="mt-1 text-[11px] font-semibold text-red-500"></p>
                @error('variant_' . $product->id)
                    <p x-show="!err" role="alert" class="mt-1 text-[11px] font-semibold text-red-500">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Selected variant price --}}
        <div x-show="cur" x-cloak style="display:none" class="mt-1 flex items-baseline gap-2">
            <span class="text-sm font-bold tracking-tight sm:text-base {{ $priceColor }}"
                  x-text="cur ? money(cur.price) : ''"></span>
        </div>

        {{-- Default price --}}
        <div x-show="!cur" class="mt-1 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 overflow-hidden">
            <span class="text-sm font-bold tracking-tight sm:text-base {{ $priceColor }}">
                @if ($priceRange)
                    ৳{{ str_replace('.00', '', number_format($priceRange['min'], 2)) }}
                    – ৳{{ str_replace('.00', '', number_format($priceRange['max'], 2)) }}
                @else
                    ৳{{ str_replace('.00', '', number_format($product->effective_price, 2)) }}
                @endif
            </span>

            @if ($priceRange)
                {{-- range: no strikethrough --}}
            @elseif ($product->isActiveFlashSale())
                <span class="text-[11px] font-normal line-through sm:text-xs {{ $oldPrice }}">
                    ৳{{ str_replace('.00', '', number_format($product->base_price, 2)) }}
                </span>
                <span class="rounded-[3px] border border-red-100 bg-red-50 px-1 py-px text-[10px] font-bold text-red-600">
                    -{{ $flashPct }}%
                </span>
            @elseif ($hasDiscount)
                <span class="text-[11px] font-normal line-through sm:text-xs {{ $oldPrice }}">
                    ৳{{ str_replace('.00', '', number_format($product->base_price, 2)) }}
                </span>
            @endif
        </div>

        {{-- ── Buttons ─────────────────────────────────────────────────── --}}
        <div class="mt-auto flex items-center gap-1.5 pt-1.5">

            {{-- Add to Cart: icon on mobile, icon + label on sm+ --}}
            <button type="button"
                    @click="run('cart')"
                    :disabled="{{ $cardOut ? 'true' : 'busy !== null' }}"
                    aria-label="Add to cart"
                    class="flex h-9 w-9 shrink-0 items-center justify-center gap-1.5 rounded-[4px] border text-[13px] font-semibold transition
                           disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto sm:px-3 sm:text-sm
                           {{ $isOcean
                                ? 'border-white/30 text-white hover:bg-white/10'
                                : 'border-primary-200 bg-primary-50 text-primary-700 hover:bg-primary-100' }}">

                <span x-show="busy !== 'cart'" class="flex items-center justify-center gap-1.5">
                    {{-- Shopping cart icon --}}
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span class="hidden sm:inline">Cart</span>
                </span>

                <span x-show="busy === 'cart'" x-cloak style="display:none"
                      class="flex items-center justify-center gap-1.5">
                    <svg class="h-5 w-5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                </span>
            </button>

            {{-- Buy Now: adds to cart + opens Quick Checkout sidebar --}}
            <button type="button"
                    @click="run('buy')"
                    :disabled="{{ $cardOut ? 'true' : 'busy !== null' }}"
                    class="flex h-9 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-[4px] bg-primary-600 px-2 text-[13px] font-semibold text-white transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm">

                <span x-show="busy !== 'buy'" class="flex items-center justify-center gap-1.5">
                    Buy Now
                    <svg class="hidden h-4 w-4 shrink-0 min-[380px]:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </span>

                <span x-show="busy === 'buy'" x-cloak style="display:none"
                      class="flex items-center justify-center gap-1.5">
                    <svg class="h-4 w-4 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span class="hidden sm:inline">Adding…</span>
                </span>
            </button>
        </div>
    </div>

    {{-- Sold-out dim overlay --}}
    @if ($cardOut)
        <div class="pointer-events-none absolute inset-0 rounded-md bg-white/50"></div>
    @endif

</div>
@endif

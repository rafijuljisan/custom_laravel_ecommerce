{{--
    Partial: livewire/shop/partials/product-card.blade.php
    Required eager-loads: 'images', 'category'
    Optional (for ratings):  withAvg('reviews','rating'), withCount('reviews as review_count')
--}}
@php
    // Drives glass vs. solid-white card styling — same setting the layout
    // (components/layouts/shop.blade.php) uses for the Ocean Glass theme.
    $theme = \App\Models\Setting::get('store_theme', 'indigo');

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
@endphp

@if ($theme === 'caravan')
    @include('livewire.shop.themes.caravan.product-card')
@else
@once
<style>
    @keyframes vp-shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-5px)} 40%{transform:translateX(5px)} 60%{transform:translateX(-4px)} 80%{transform:translateX(4px)} }
    .vp-shake { animation: vp-shake .45s ease-in-out; }
    @media (prefers-reduced-motion: reduce) { .vp-shake { animation: none; } }
</style>
@endonce
<div x-data="{{ $pickerData }}" class="group {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-white border-gray-100' }} rounded-2xl border shadow-sm hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 overflow-hidden flex flex-col h-full relative">

    {{-- ── Image ──────────────────────────────────────────────────────────── --}}
    <a href="{{ route('product.detail', $product->slug) }}"
       class="block relative overflow-hidden aspect-square {{ $theme === 'ocean' ? 'bg-white/5' : 'bg-gray-50/50' }} flex-shrink-0">

        @if ($thumb)
            <picture>
                @if($thumbWebp ?? null)
                    <source type="image/webp" srcset="{{ $thumbWebp }}">
                @endif
                <img src="{{ $thumb }}"
                    alt="{{ $product->name }}"
                    loading="lazy"
                    decoding="async"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out">
            </picture>
        @else
            <div class="w-full h-full flex items-center justify-center {{ $theme === 'ocean' ? 'text-white/30 bg-white/5' : 'text-gray-300 bg-gray-100/50' }}">
                <svg class="w-12 h-12 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        @endif

        {{-- Subtle hover overlay --}}
        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/5 transition-colors duration-300"></div>

        {{-- ── Badges top-left ──────────────────────────────────────────── --}}
        {{-- ── Badges: TOP-LEFT — max 1 badge, priority order ─────────────── --}}
        <div class="absolute top-2.5 left-2.5 z-10">
            @if ($product->isActiveFlashSale())
                <span class="inline-flex items-center gap-1 bg-red-500 text-white
                            text-[10px] font-bold px-2 py-0.5 rounded-full
                            shadow-md tracking-wide">
                    ⚡ {{ $flashPct }}% OFF
                </span>
            @elseif ($product->discount_price && ($product->discount_percent ?? 0) > 0)
                <span class="inline-flex items-center bg-red-500 text-white
                            text-[10px] font-bold px-2 py-0.5 rounded-full
                            shadow-md tracking-wide">
                    −{{ $product->discount_percent }}%
                </span>
            @elseif ($product->is_featured)
                <span class="inline-flex items-center gap-1 bg-amber-400 text-amber-900
                            text-[10px] font-bold px-2 py-0.5 rounded-full
                            shadow-md tracking-wide uppercase">
                    ★ Featured
                </span>
            @endif
        </div>

        {{-- ── Image count — TOP-RIGHT ─────────────────────────────────────── --}}
        @if ($imageCount > 1)
            <span class="absolute top-2.5 right-2.5 flex items-center gap-1
                        bg-black/35 backdrop-blur-sm text-white
                        text-[10px] font-bold px-1.5 py-0.5 rounded-full z-10">
                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM14 11a1 1 0 011 1v1h1a1 1 0 110 2h-1v1a1 1 0 11-2 0v-1h-1a1 1 0 110-2h1v-1a1 1 0 011-1z"/>
                </svg>
                {{ $imageCount }}
            </span>
        @endif

        {{-- ── Stock status — BOTTOM STRIP (only when needed) ─────────────── --}}
        @if ($cardOut)
            <div class="absolute bottom-0 inset-x-0 z-10
                        bg-gray-900/75 backdrop-blur-sm
                        text-white text-[10px] font-bold
                        text-center py-1 tracking-widest uppercase">
                Sold Out
            </div>
        @elseif (! $hasVariants && $product->isLowStock())
            <div class="absolute bottom-0 inset-x-0 z-10
                        bg-orange-500/85 backdrop-blur-sm
                        text-white text-[10px] font-bold
                        text-center py-1 tracking-wide uppercase">
                ● Only {{ $product->stock_quantity }} left
            </div>
        @endif
    </a>

    {{-- ── Info ────────────────────────────────────────────────────────────── --}}
    <div class="p-4 flex flex-col flex-1">

        {{-- Category + Featured in one line --}}
        <div class="flex items-center justify-between mb-1">
            @if (!empty($product->category))
                <p class="text-[10px] font-medium text-primary-500 tracking-wider uppercase {{ $theme === 'ocean' ? 'opacity-90' : 'opacity-70' }} truncate">
                    {{ $product->category->name }}
                </p>
            @endif
            @if ($product->is_featured && ($product->isActiveFlashSale() || ($product->discount_price && ($product->discount_percent ?? 0) > 0)))
                <span class="text-[9px] font-bold text-amber-500 uppercase tracking-wider shrink-0">★ Featured</span>
            @endif
        </div>

        {{-- Name --}}
        <a href="{{ route('product.detail', $product->slug) }}"
           class="text-[13px] sm:text-sm font-medium {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-800' }} hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
            {{ $product->name }}
        </a>

        {{-- ── Star rating ─────────────────────────────────────────────── --}}
        @if (!empty($product->review_count) && $product->review_count > 0)
            <div class="flex items-center gap-1.5 mt-1.5">
                <div class="flex items-center gap-0.5">
                    @for ($s = 1; $s <= 5; $s++)
                        <svg class="w-3 h-3 {{ $s <= round($product->average_rating ?? 0) ? 'text-amber-400' : 'text-gray-200' }}"
                             fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endfor
                </div>
                <span class="text-[11px] font-bold text-amber-500">{{ number_format($product->average_rating ?? 0, 1) }}</span>
                <span class="text-[10px] text-gray-400 font-medium">({{ $product->review_count }})</span>
            </div>
        @endif

        {{-- ── Price ─────────────────────────────────────────────────────── --}}
        {{-- ── Variant chips ─────────────────────────────────────────────── --}}
        @if ($hasVariants)
            <div class="mt-2.5" :class="{ 'vp-shake': shake }">
                <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="{{ $variantLabel }}">
                    @foreach ($variantRows as $v)
                        <button type="button" role="radio"
                                @if ($v['out']) disabled @endif
                                @click="pick({{ $v['id'] }})"
                                :aria-checked="(sel === {{ $v['id'] }}).toString()"
                                class="min-h-[30px] px-2.5 py-1 text-[11px] sm:text-xs font-semibold rounded-lg border transition
                                       {{ $v['out'] ? 'opacity-40 line-through cursor-not-allowed' : '' }}"
                                :class="sel === {{ $v['id'] }}
                                    ? 'bg-primary-600 border-primary-600 text-white shadow-sm'
                                    : '{{ $theme === 'ocean' ? 'border-white/25 text-white/80 hover:border-white/60' : 'border-gray-200 text-gray-600 hover:border-primary-400' }}'">
                            {{ $v['label'] }}
                        </button>
                    @endforeach
                </div>
                <p x-show="err" x-cloak style="display:none" x-text="err" role="alert"
                   class="mt-1.5 text-[11px] font-semibold text-red-500"></p>
                @error('variant_' . $product->id)
                    <p x-show="!err" role="alert" class="mt-1.5 text-[11px] font-semibold text-red-500">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Selected variant price --}}
        <div x-show="cur" x-cloak style="display:none" class="mt-3 flex items-baseline gap-2">
            <span class="text-sm sm:text-base font-bold tracking-tight {{ $product->isActiveFlashSale() ? 'text-red-600' : 'text-primary-600' }}"
                  x-text="cur ? money(cur.price) : ''"></span>
        </div>

        <div x-show="!cur" class="mt-3 flex flex-wrap items-baseline gap-1.5 sm:gap-2 overflow-hidden">

            {{-- Effective price (flash → discount → base), or variant range --}}
            <span class="text-sm sm:text-base font-bold tracking-tight
                        {{ $product->isActiveFlashSale() ? 'text-red-600' : 'text-primary-600' }}">
                @if ($priceRange)
                    ৳{{ str_replace('.00', '', number_format($priceRange['min'], 2)) }}
                    – ৳{{ str_replace('.00', '', number_format($priceRange['max'], 2)) }}
                @else
                    ৳{{ str_replace('.00', '', number_format($product->effective_price, 2)) }}
                @endif
            </span>

            {{-- Strikethrough base price (not shown for ranges) --}}
            @if ($priceRange)
                {{-- range: no strikethrough --}}
            @elseif ($product->isActiveFlashSale())
                <span class="text-[11px] sm:text-xs font-normal {{ $theme === 'ocean' ? 'text-white/50 decoration-white/30' : 'text-gray-400 decoration-gray-300' }} line-through">
                    ৳{{ str_replace('.00', '', number_format($product->base_price, 2)) }}
                </span>
                <span class="text-[10px] font-bold text-red-600 bg-red-50 border border-red-100 px-1.5 py-0.5 rounded-md">
                    ⚡ -{{ $flashPct }}%
                </span>
            @elseif ($product->discount_price && $product->discount_price < $product->base_price)
                <span class="text-[11px] sm:text-xs font-normal {{ $theme === 'ocean' ? 'text-white/50 decoration-white/30' : 'text-gray-400 decoration-gray-300' }} line-through">
                    ৳{{ str_replace('.00', '', number_format($product->base_price, 2)) }}
                </span>
            @endif

        </div>

        {{-- ── Buttons ─────────────────────────────────────────────────── --}}
        <div class="mt-auto pt-4 flex items-center gap-2.5">

            {{-- Add to Cart --}}
            {{-- Mobile: icon-only square | sm+: icon + "Cart" label --}}
            <button type="button"
                    @click="run('cart')"
                    :disabled="{{ $cardOut ? 'true' : 'busy !== null' }}"
                    class="relative shrink-0 flex items-center justify-center text-xs font-bold
                           text-primary-700 bg-primary-50 hover:bg-primary-100
                           disabled:opacity-50 disabled:cursor-not-allowed
                           w-10 h-10 sm:w-auto sm:h-auto sm:px-3 sm:py-2.5
                           rounded-xl transition duration-300 overflow-hidden">

                <span x-show="busy !== 'cart'" class="flex items-center justify-center gap-1.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M12 12v6m3-3H9"/>
                    </svg>
                    <span class="hidden sm:inline">Cart</span>
                </span>

                <span x-show="busy === 'cart'" x-cloak style="display:none"
                      class="flex items-center justify-center gap-1.5">
                    <svg class="animate-spin w-5 h-5 text-primary-600 shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span class="hidden sm:inline">Adding…</span>
                </span>
            </button>

            {{-- Buy Now: adds to cart + opens Quick Checkout sidebar --}}
            <button type="button"
                    @click="run('buy')"
                    :disabled="{{ $cardOut ? 'true' : 'busy !== null' }}"
                    class="flex-1 flex items-center justify-center gap-1.5 text-[11px] sm:text-xs font-medium
                           text-white bg-primary-600 hover:bg-primary-700
                           disabled:opacity-50 disabled:cursor-not-allowed
                           shadow-sm hover:shadow px-2 sm:px-3 py-2 rounded-xl
                           transition duration-300 whitespace-nowrap">

                <span x-show="busy !== 'buy'" class="flex items-center justify-center gap-1.5">
                    Buy Now
                    <svg class="w-3.5 h-3.5 shrink-0 hidden min-[380px]:block"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </span>

                <span x-show="busy === 'buy'" x-cloak style="display:none"
                      class="flex items-center justify-center gap-1.5">
                    <svg class="animate-spin w-3.5 h-3.5 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span class="hidden sm:inline">Adding…</span>
                </span>
            </button>
        </div>
    </div>

    {{-- ── Sold-out dim overlay ─────────────────────────────────────────────── --}}
    @if ($cardOut)
        <div class="absolute inset-0 bg-white/50 rounded-2xl pointer-events-none"></div>
    @endif

</div>
@endif

<div>
{{--
    ╔══════════════════════════════════════════════════════════════════╗
    ║  Product Detail Page — Complete Modern Rewrite                  ║
    ║  • x-data wraps card + modal (same scope, modal works)          ║
    ║  • Thumbnails on LEFT, main image on RIGHT                      ║
    ║  • Badges overlay image (absolute, bottom-left)                 ║
    ║  • Desktop: image col = full card height (self-stretch)         ║
    ║  • Mobile: shorter image, compact layout                        ║
    ║  • Uses primary-* CSS theme vars throughout                     ║
    ╚══════════════════════════════════════════════════════════════════╝
--}}

@if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    @include('livewire.shop.themes.caravan.product-detail')
@elseif (\App\Models\Setting::get('store_theme', 'indigo') === 'glass')
    @include('livewire.shop.themes.glass.product-detail')
@else
@php
    // Same setting key used across the layout, home, product-card, search, and grid views.
    $theme = \App\Models\Setting::get('store_theme', 'indigo');

    $mediaImages = $product->getMedia('images');
    $images = $mediaImages->isNotEmpty()
        ? $mediaImages->map(fn($m) => (object)[
            'url'      => $m->getUrl(),
            'alt_text' => $m->name ?? $product->name,
          ])->values()
        : $product->images->map(fn($img) => (object)[
            'url'      => $img->url,
            'alt_text' => $img->alt_text ?? $product->name,
          ])->values();

    $flashPct = ($product->isActiveFlashSale() && $product->base_price > 0)
        ? (int) round((($product->base_price - $product->flash_price) / $product->base_price) * 100)
        : 0;

    $fmtMoney   = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
    // Variant price range, shown until the customer chooses a variant (null = single price).
    $priceRange = $selectedVariantId ? null : $product->price_range;
@endphp

{{-- ══════════════════════════════════════════════════════════════════
     ONE x-data wrapper that owns BOTH the card AND the modal
     so `active` and `modalOpen` are shared across both elements.
════════════════════════════════════════════════════════════════════ --}}
<div class="max-w-[1440px] mx-auto px-3 sm:px-6 lg:px-8 py-5 sm:py-10"
     x-data="{
         active: {{ $activeImageIndex ?? 0 }},
         modalOpen: false,
         get count() { return {{ $images->count() }}; }
     }"
     @variant-image-selected.window="active = $event.detail.index">
     <style>
        @keyframes shimmer-slide {
            0%   { transform: translateX(-100%) skewX(-20deg); }
            100% { transform: translateX(250%) skewX(-20deg); }
        }
        @keyframes bolt-flicker {
            0%, 90%, 100% { opacity: 1;    transform: scale(1); }
            95%            { opacity: 0.6; transform: scale(0.92) translateY(-1px); }
        }
        .buy-now-shimmer {
            animation: shimmer-slide 2.2s ease-in-out infinite;
        }
        .buy-now-bolt {
            animation: bolt-flicker 2.2s ease-in-out infinite;
        }
    </style>

    {{-- ── Breadcrumb ─────────────────────────────────────────────── --}}
    <nav class="flex items-center gap-1.5 text-xs {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} mb-5 font-medium overflow-x-auto whitespace-nowrap pb-1">
        <a href="{{ route('home') }}" class="hover:text-primary-600 transition-colors">Home</a>
        <svg class="w-3 h-3 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('shop') }}" class="hover:text-primary-600 transition-colors">Shop</a>
        @if ($product->category)
            <svg class="w-3 h-3 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('category', $product->category->slug) }}" class="hover:text-primary-600 transition-colors">{{ $product->category->name }}</a>
        @endif
        <svg class="w-3 h-3 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="{{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-700' }} font-semibold truncate max-w-[160px]">{{ $product->name }}</span>
    </nav>

    {{-- ══════════════════════════════════════════════════════════════
         MAIN PRODUCT CARD
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl shadow-sm overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-stretch">

            {{-- ══ IMAGE COLUMN ══════════════════════════════════════ --}}
            {{-- On desktop this column is md:w-[46%] and stretches to full card height --}}
            <div class="md:w-[46%] shrink-0 {{ $theme === 'ocean' ? 'md:border-r md:border-white/15' : 'md:border-r border-gray-100' }} flex flex-col" wire:ignore>

                {{-- Inner flex: [thumb strip] + [main image] side-by-side.
                     items-start + the square main image defines the row height;
                     the thumbnail strip stretches to match it and scrolls if needed. --}}
                <div class="flex items-stretch">

                    {{-- ── Vertical thumbnail strip (LEFT of main image) ── --}}
                    @if ($images->count() > 1)
                        <div class="flex flex-col gap-2 p-2 overflow-y-auto
                                    self-stretch
                                    w-[58px] sm:w-[68px] shrink-0
                                    {{ $theme === 'ocean' ? 'border-r border-white/15 bg-white/5' : 'border-r border-gray-100 bg-gray-50/40' }}
                                    scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
                            @foreach ($images as $i => $img)
                                <button wire:key="thumb-modal-{{ $i }}" @click="active = {{ $i }}"
                                        class="w-full aspect-square rounded-lg overflow-hidden border-2 flex-shrink-0 transition-all duration-200"
                                        :class="active === {{ $i }}
                                            ? 'border-primary-500 shadow-sm ring-1 ring-primary-200'
                                            : 'border-gray-200 hover:border-gray-400'">
                                    <img wire:key="modal-image-{{ $i }}" src="{{ $img->url }}"
                                         alt="{{ $img->alt_text ?? '' }}"
                                         class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- ── Main image area ── --}}
                    {{-- Fixed height on mobile, flex-1 stretches on desktop.
                         Swipe left/right on mobile to change image before opening the modal. --}}
                    <div class="flex-1 min-w-0 relative bg-gray-50 cursor-zoom-in overflow-hidden touch-pan-y
                                aspect-square self-start"
                         x-data="{ touchStartX: 0, touchStartY: 0, swiped: false }"
                         @touchstart="touchStartX = $event.changedTouches[0].screenX; touchStartY = $event.changedTouches[0].screenY; swiped = false"
                         @touchend="
                            let dx = $event.changedTouches[0].screenX - touchStartX;
                            let dy = $event.changedTouches[0].screenY - touchStartY;
                            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                                swiped = true;
                                if (dx < 0) { active = (active + 1) % count; } else { active = (active - 1 + count) % count; }
                            }
                         "
                         @click="if (!swiped) modalOpen = true">

                        @if ($images->isNotEmpty())
                            @foreach ($images as $i => $img)
                                {{-- absolute inset-0 makes image fill the full container box --}}
                                <img wire:key="main-image-{{ $i }}" src="{{ $img->url }}"
                                    alt="{{ $img->alt_text ?? $product->name }}"
                                    x-show="active === {{ $i }}"
                                    x-transition:enter="transition-opacity duration-200"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                    decoding="async"
                                    class="absolute inset-0 w-full h-full object-cover select-none">
                            @endforeach
                        @else
                            <div class="absolute inset-0 flex items-center justify-center">
                                <svg class="w-16 h-16 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif

                        {{-- ── Overlay Badges (bottom-left, always over image) ── --}}
                        <div class="absolute top-3 right-3 flex flex-col gap-1.5 items-end z-10 pointer-events-none">
                            @if ($product->is_featured)
                                <span class="inline-flex items-center gap-1 bg-gradient-to-r from-amber-400 to-yellow-300
                                            text-amber-900 text-[10px] font-bold px-2.5 py-1 rounded-md
                                            shadow-[0_2px_8px_rgba(251,191,36,0.45)] tracking-wide uppercase">
                                    <svg class="w-2.5 h-2.5 fill-amber-700" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    Featured
                                </span>
                            @endif
                            @if ($product->isActiveFlashSale() && $product->base_price > 0)
                                <span class="inline-flex items-center bg-gradient-to-br from-rose-500 to-red-600
                                            text-white text-[11px] font-bold px-2.5 py-1 rounded-md
                                            shadow-[0_2px_8px_rgba(239,68,68,0.4)] tracking-wide">
                                    −{{ $flashPct }}%
                                </span>
                            @elseif ($product->discount_price && !$product->isActiveFlashSale())
                                <span class="inline-flex items-center bg-gradient-to-br from-rose-500 to-red-600
                                            text-white text-[11px] font-bold px-2.5 py-1 rounded-md
                                            shadow-[0_2px_8px_rgba(239,68,68,0.4)] tracking-wide">
                                    −{{ $product->discount_percent }}%
                                </span>
                            @endif

                            {{-- ✅ ADD THIS BLOCK --}}
                            @if ($product->isOutOfStock())
                                <span class="inline-flex items-center gap-1 bg-gray-900/85 backdrop-blur-sm
                                            text-white text-[10px] font-bold px-2.5 py-1 rounded-md
                                            shadow-sm tracking-wide uppercase">
                                    Sold Out
                                </span>
                            @elseif ($product->isLowStock())
                                <span class="inline-flex items-center gap-1 bg-orange-500/90 backdrop-blur-sm
                                            text-white text-[10px] font-bold px-2.5 py-1 rounded-md
                                            shadow-sm tracking-wide uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                    Only {{ $product->stock_quantity }} left
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 bg-green-500/85 backdrop-blur-sm
                                            text-white text-[10px] font-bold px-2.5 py-1 rounded-md
                                            shadow-sm tracking-wide uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    In Stock
                                </span>
                            @endif
                            {{-- ✅ END ADD --}}

                        </div>

                        {{-- ── Prev / Next arrows ── --}}
                        @if ($images->count() > 1)
                            <button @click.stop="active = (active - 1 + count) % count"
                                    class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full
                                           bg-white/90 backdrop-blur-sm border border-gray-200 shadow-sm
                                           flex items-center justify-center text-gray-600
                                           hover:text-primary-600 hover:border-primary-300 transition z-10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button @click.stop="active = (active + 1) % count"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full
                                           bg-white/90 backdrop-blur-sm border border-gray-200 shadow-sm
                                           flex items-center justify-center text-gray-600
                                           hover:text-primary-600 hover:border-primary-300 transition z-10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ══ PRODUCT INFO COLUMN ═══════════════════════════════ --}}
            <div class="flex-1 p-4 sm:p-5 lg:p-6 flex flex-col gap-2.5 {{ $theme === 'ocean' ? 'border-t md:border-t-0 border-white/15' : 'border-t md:border-t-0 border-gray-100' }}" @click.stop>

                {{-- Category pill --}}
                @if ($product->category)
                    <a href="{{ route('category', $product->category->slug) }}"
                       class="self-start text-[10px] font-bold tracking-widest text-primary-600
                              uppercase hover:text-primary-700 transition-colors
                              bg-primary-50 px-2.5 py-0.5 rounded-full border border-primary-100">
                        {{ $product->category->name }}
                    </a>
                @endif

                {{-- Product name --}}
                <h1 class="text-lg sm:text-xl font-semibold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} leading-snug tracking-tight">
                    {{ $product->name }}
                </h1>

                {{-- Rating --}}
                @if ($product->review_count > 0)
                    <div class="flex items-center gap-2">
                        <div class="flex text-amber-400 text-sm leading-none gap-px">
                            @for ($s = 1; $s <= 5; $s++)
                                @if ($s <= floor($product->average_rating))
                                    <span>★</span>
                                @elseif ($s - $product->average_rating < 1)
                                    <span class="opacity-40">★</span>
                                @else
                                    <span class="text-gray-200">★</span>
                                @endif
                            @endfor
                        </div>
                        <span class="text-xs font-semibold text-gray-700">{{ $product->average_rating }}</span>
                        <a href="#reviews" class="text-[11px] text-gray-400 hover:text-primary-600 transition font-medium">
                            ({{ $product->review_count }} review{{ $product->review_count !== 1 ? 's' : '' }})
                        </a>
                    </div>
                @endif

                {{-- Price block --}}
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xl sm:text-2xl font-bold tracking-tight
                                {{ $product->isActiveFlashSale() ? 'text-red-600' : 'text-primary-600' }}">
                        @if ($priceRange)
                            {{ $fmtMoney($priceRange['min']) }} – {{ $fmtMoney($priceRange['max']) }}
                        @else
                            ৳{{ number_format($effectivePrice, 2) }}
                        @endif
                    </span>

                    @if ($priceRange)
                        {{-- range: no strikethrough / savings badge --}}
                    @elseif ($product->isActiveFlashSale())
                        <span class="text-sm font-medium text-gray-400 line-through leading-none">
                            ৳{{ number_format($product->base_price, 2) }}
                        </span>
                        <span class="text-[11px] font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded-full
                                    border border-red-100 leading-none">
                            ⚡ -{{ $flashPct }}%
                        </span>
                    @elseif ($product->discount_price && !$selectedVariantId)
                        <span class="text-sm font-medium text-gray-400 line-through leading-none">
                            ৳{{ number_format($product->base_price, 2) }}
                        </span>
                        <span class="text-[11px] font-bold text-green-700 bg-green-50 px-2 py-0.5 rounded-full
                                    border border-green-200 leading-none">
                            Save {{ $product->discount_percent }}%
                        </span>
                    @endif
                </div>

                {{-- Variants --}}
                @if ($product->variants->isNotEmpty())
                    @foreach ($product->variants->groupBy('attribute_name') as $attrName => $variants)
                        <div>
                            <p class="text-[11px] font-bold text-gray-400 mb-1.5 uppercase tracking-widest">{{ $attrName }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($variants as $variant)
                                    <button wire:click="selectVariant({{ $variant->id }})"
                                            title="{{ $variant->display_name }}"
                                            @class([
                                                'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all border-2',
                                                'border-primary-500 bg-primary-50 text-primary-700 shadow-sm' => $selectedVariantId === $variant->id,
                                                'border-gray-200 bg-white text-gray-300 line-through cursor-not-allowed opacity-50' => $variant->isOutOfStock(),
                                                'border-gray-200 bg-white text-gray-600 hover:border-primary-300 hover:text-primary-600' => $selectedVariantId !== $variant->id && !$variant->isOutOfStock(),
                                            ])
                                            @if ($variant->isOutOfStock()) disabled @endif>
                                        {{ $variant->attribute_value }}
                                        @if ($variant->price_override === null && $variant->price_adjustment != 0)
                                            <span class="text-[10px] ml-0.5 opacity-70">
                                                ({{ $variant->price_adjustment > 0 ? '+' : '' }}৳{{ number_format($variant->price_adjustment, 0) }})
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- Always rendered so the window event can scroll to it; text only after a failed attempt --}}
                    <div id="variant-picker-error"
                         @variant-required.window="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
                        @if ($variantError)
                            <p role="alert"
                               class="flex items-center gap-1.5 text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2">
                                ⚠ {{ $variantError }}
                            </p>
                        @endif
                    </div>
                @endif

                {{-- Quantity --}}
                <div>
                    <p class="text-[11px] font-bold text-gray-400 mb-1.5 uppercase tracking-widest">Quantity</p>
                    <div class="inline-flex items-center {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-white border border-gray-200' }} rounded-xl overflow-hidden shadow-sm">
                        <button wire:click="decrementQty"
                                class="w-9 h-9 flex items-center justify-center text-gray-500
                                       hover:bg-gray-50 hover:text-primary-600 transition text-xl border-r border-gray-200">−</button>
                        <span class="w-11 text-center text-sm font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $quantity }}</span>
                        <button wire:click="incrementQty"
                                class="w-9 h-9 flex items-center justify-center text-gray-500
                                       hover:bg-gray-50 hover:text-primary-600 transition text-xl border-l border-gray-200">+</button>
                    </div>
                </div>

                {{-- Cart success flash --}}
                @if (session()->has('cart_success'))
                    <div class="px-3.5 py-2.5 bg-green-50 border border-green-200 text-green-700 text-xs font-semibold rounded-xl flex items-center gap-2"
                         x-data x-init="setTimeout(() => $el.remove(), 3000)">
                        <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        {{ session('cart_success') }}
                    </div>
                @endif

                {{-- ── Action Buttons ─────────────────────────────── --}}
                <div class="flex flex-col gap-2 mt-1">

                    {{-- Row 1: Add to Cart + Buy Now --}}
                    <div class="grid grid-cols-2 gap-2 sm:gap-3">
                        <button wire:click="addToCart"
                                wire:loading.attr="disabled"
                                wire:target="addToCart"
                                @if ($product->isOutOfStock()) disabled @endif
                                 class="flex min-h-[48px] min-w-0 items-center justify-center gap-1.5 whitespace-nowrap border-2 bg-transparent
                                       font-semibold px-3 py-2 rounded-[4px] text-[15px] sm:min-h-[52px] sm:gap-2 sm:text-base
                                       transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:translate-y-0
                                       disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none
                                       {{ $theme === 'ocean'
                                            ? 'border-white/50 text-white hover:bg-white hover:text-primary-700'
                                            : 'border-primary-600 text-primary-600 hover:bg-primary-600 hover:text-white' }}">
                            <span wire:loading.remove wire:target="addToCart" class="flex items-center gap-1.5 sm:gap-2">
                                <svg class="hidden min-[360px]:block w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                ADD TO CART
                            </span>
                            <span wire:loading wire:target="addToCart" class="flex items-center gap-2">
                                <svg class="animate-spin w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                                </svg>
                                Adding…
                            </span>
                        </button>

                        <button wire:click="buyNow"
                                wire:loading.attr="disabled"
                                wire:target="buyNow"
                                @if ($product->isOutOfStock()) disabled @endif
                                class="relative flex items-center justify-center gap-2 border-2 border-orange-500
                                    bg-orange-500 hover:bg-orange-600 hover:border-orange-600 active:bg-orange-700
                                    text-white font-semibold px-3 py-2 rounded-[4px] text-[15px] sm:text-base overflow-hidden
                                    min-h-[48px] sm:min-h-[52px] min-w-0 whitespace-nowrap
                                    transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-orange-500/30 active:translate-y-0
                                    disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">

                            <span class="buy-now-shimmer absolute inset-0 w-1/3
                                        bg-gradient-to-r from-transparent via-white/25 to-transparent
                                        pointer-events-none">
                            </span>

                            <svg class="buy-now-bolt hidden min-[360px]:block w-5 h-5 shrink-0"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>

                            BUY NOW
                        </button>
                    </div>

                    {{-- Row 2: WhatsApp + Call --}}
                    <div class="grid grid-cols-2 gap-2 sm:gap-3">
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsappNumber) }}?text={{ urlencode('I want to order: ' . $product->name) }}"
                        target="_blank"
                        class="flex min-h-[48px] min-w-0 items-center justify-center gap-1.5 whitespace-nowrap border-2 border-[#25D366]
                                bg-[#25D366] hover:bg-[#1ebe5d] hover:border-[#1ebe5d]
                                text-white font-semibold px-3 py-2 rounded-[4px] text-[15px] sm:min-h-[52px] sm:gap-2 sm:text-base
                                transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-[#25D366]/30 active:translate-y-0">
                            <svg class="hidden min-[360px]:block w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            <span class="hidden sm:inline">Order On</span> WhatsApp
                        </a>

                        <a href="tel:{{ $storePhone }}"
                        class="flex min-h-[48px] min-w-0 flex-col items-center justify-center gap-0 border-2 bg-transparent
                                font-semibold px-3 py-1.5 rounded-[4px] sm:min-h-[52px]
                                transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:translate-y-0
                                {{ $theme === 'ocean'
                                     ? 'border-white/50 text-white hover:bg-white hover:text-indigo-700'
                                     : 'border-indigo-600 text-indigo-600 hover:bg-indigo-600 hover:text-white' }}">
                            <span class="flex max-w-full items-center gap-1.5 sm:gap-2">
                                <svg class="hidden sm:block w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.948V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 7V5z"/></svg>
                                <span class="min-w-0 truncate text-[14px] sm:text-lg font-bold leading-tight tracking-normal sm:tracking-wide">{{ $storePhone }}</span>
                            </span>
                            <span class="text-[10px] sm:text-xs font-medium leading-tight opacity-80 uppercase tracking-wider">Call for Order</span>
                        </a>
                    </div>

                    {{-- Wishlist + Share row --}}
                    <div class="flex items-center gap-2 pt-0.5" x-data="{ copied: false }">
                        {{-- Wishlist --}}
                        <button wire:click="toggleWishlist"
                                class="flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border-2
                                       font-semibold text-sm transition-all
                                       {{ $isWishlisted
                                            ? 'border-red-300 bg-red-50 text-red-500'
                                            : ($theme === 'ocean' ? 'border-white/25 text-white/70 hover:border-red-300 hover:text-red-400' : 'border-gray-200 text-gray-500 hover:border-red-200 hover:text-red-400') }}">
                            <svg class="w-4 h-4" fill="{{ $isWishlisted ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            <span class="sm:hidden text-xs">{{ $isWishlisted ? 'Saved' : 'Wishlist' }}</span>
                        </button>

                        {{-- Divider --}}
                        <div class="flex-1 h-px {{ $theme === 'ocean' ? 'bg-white/15' : 'bg-gray-100' }}"></div>

                        {{-- Share icons --}}
                        @php
                            $shareUrl   = urlencode(request()->fullUrl());
                            $shareTitle = urlencode($product->name);
                        @endphp
                        <span class="text-[10px] font-semibold {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-400' }} uppercase tracking-wider">Share</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank"
                           class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#1877F2] text-white hover:opacity-90 transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.413c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
                        </a>
                        <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank"
                           class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#25D366] text-white hover:opacity-90 transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </a>
                        <button @click="navigator.clipboard.writeText('{{ request()->fullUrl() }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                class="w-8 h-8 rounded-lg flex items-center justify-center bg-gray-100 text-gray-500 hover:bg-gray-200 transition shadow-sm">
                            <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Short description --}}
                @if ($product->short_description)
                    <div class="prose prose-sm max-w-none {{ $theme === 'ocean' ? 'prose-invert text-white/80' : 'text-gray-500' }} leading-relaxed font-normal">
                        {!! $product->short_description !!}
                    </div>
                @endif

                {{-- Tags --}}
                @if ($product->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($product->tags as $tag)
                            <span class="text-[11px] font-medium {{ $theme === 'ocean' ? 'bg-white/10 text-white/70' : 'bg-gray-100 text-gray-500' }} px-2.5 py-1 rounded-lg hover:bg-primary-50 hover:text-primary-600 transition cursor-default">
                                #{{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Trust badges (premium) --}}
                @php
                    $trustItems = [
                        [
                            'title' => 'Fast Delivery',
                            'sub'   => 'Across Bangladesh',
                            'path'  => 'M3 7h11v10H3zM14 10h4l3 3v4h-7M7.5 19.25a1.75 1.75 0 100-3.5 1.75 1.75 0 000 3.5zM17.5 19.25a1.75 1.75 0 100-3.5 1.75 1.75 0 000 3.5z',
                        ],
                        [
                            'title' => 'Secure Payment',
                            'sub'   => '100% Protected',
                            'path'  => 'M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6l8-3zM9 12l2 2 4-4',
                        ],
                        [
                            'title' => 'Easy Returns',
                            'sub'   => '7-Day Policy',
                            'path'  => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                        ],
                    ];
                @endphp

                <div class="mt-auto pt-3">
                    <div class="grid grid-cols-3 overflow-hidden rounded-md border-t-2 border-t-primary-500
                                {{ $theme === 'ocean'
                                    ? 'glass-water-subtle divide-x divide-white/15'
                                    : 'border border-gray-200 bg-gradient-to-b from-primary-50/60 to-white shadow-sm divide-x divide-gray-200' }}">

                        @foreach ($trustItems as $item)
                            <div class="group flex flex-col items-center gap-1.5 px-1.5 py-3 text-center transition-colors
                                        sm:flex-row sm:items-center sm:gap-3 sm:px-3 sm:text-left
                                        {{ $theme === 'ocean' ? 'hover:bg-white/5' : 'hover:bg-primary-50/70' }}">

                                {{-- Icon tile --}}
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[4px] transition-transform duration-200 group-hover:scale-105 sm:h-10 sm:w-10
                                             {{ $theme === 'ocean'
                                                ? 'bg-white/10 text-white ring-1 ring-white/25'
                                                : 'bg-primary-600 text-white shadow-sm shadow-primary-600/30' }}">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $item['path'] }}"/>
                                    </svg>
                                </span>

                                {{-- Text --}}
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold leading-tight sm:text-[13px]
                                                 {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $item['title'] }}</span>
                                    <span class="mt-0.5 block text-[10px] font-medium leading-tight sm:text-[11px]
                                                 {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }}">{{ $item['sub'] }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>{{-- /info column --}}
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         LIGHTBOX MODAL
         Lives INSIDE the same x-data div, so `active` and `modalOpen`
         are shared. This is the key fix.
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($images->isNotEmpty())
        <div wire:ignore x-show="modalOpen"
             x-data="{ zoomed: false }"
             x-transition:enter="transition duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="modalOpen = false"
             @click.self="modalOpen = false"
             x-cloak
             style="display:none"
             class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/85 backdrop-blur-sm p-4">

            <div class="relative w-full max-w-4xl" @click.stop>

                {{-- Close button --}}
                <button @click="modalOpen = false"
                        class="absolute -top-11 right-0 flex items-center gap-1.5 text-white/80
                               hover:text-white transition text-sm font-semibold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Close
                </button>

                {{-- Image area — object-contain so the whole photo is visible (no cropping),
                     with tap/click-to-zoom + native scroll/pinch panning once zoomed.
                     NOTE: fit-view and zoomed-view are two separate, non-flex layers on
                     purpose — flex centering inside an overflow:auto box clips the top of
                     tall images and makes it unreachable even with scrolling. Grid with
                     `place-items: safe center` (zoomed view) avoids that entirely. --}}
                <div class="relative bg-black/5 rounded-2xl overflow-hidden
                            h-[55vh] sm:h-[70vh] max-h-[85vh]"
                     x-data="{ zoomed: false, touchStartX: 0, touchStartY: 0 }"
                     @keydown.window="if ($event.key === 'z') zoomed = !zoomed"
                     @keydown.window="if (!zoomed && $event.key === 'ArrowLeft') active = (active - 1 + count) % count"
                     @keydown.window="if (!zoomed && $event.key === 'ArrowRight') active = (active + 1) % count">

                    {{-- Fit view: whole image always visible, correctly centered, never cropped.
                         Swipe left/right on mobile to change image (only active when not
                         zoomed, so it never fights with the zoomed view's pan/pinch). --}}
                    <div x-show="!zoomed"
                         class="absolute inset-0 flex items-center justify-center p-2 sm:p-4 touch-pan-y"
                         @touchstart="touchStartX = $event.changedTouches[0].screenX; touchStartY = $event.changedTouches[0].screenY"
                         @touchend="
                            let dx = $event.changedTouches[0].screenX - touchStartX;
                            let dy = $event.changedTouches[0].screenY - touchStartY;
                            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                                if (dx < 0) { active = (active + 1) % count; } else { active = (active - 1 + count) % count; }
                            }
                         ">
                        @foreach ($images as $i => $img)
                            <img src="{{ $img->url }}"
                                alt="{{ $img->alt_text ?? $product->name }}"
                                x-show="active === {{ $i }}"
                                x-transition:enter="transition-opacity duration-200"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                decoding="async"
                                @click="zoomed = true"
                                class="max-w-full max-h-full w-auto h-auto object-contain select-none cursor-zoom-in">
                        @endforeach
                    </div>

                    {{-- Zoomed view: scrollable/pannable. `place-items: safe center` (not
                         flex) is the key fix — it centers when the image fits, but as soon
                         as it overflows it falls back to top/left alignment so scrolling can
                         actually reach every edge instead of clipping the top permanently. --}}
                    <div x-show="zoomed" x-cloak
                         class="absolute inset-0 overflow-auto cursor-grab active:cursor-grabbing"
                         style="-webkit-overflow-scrolling: touch; touch-action: pan-x pan-y pinch-zoom; display: grid; place-items: safe center;">
                        @foreach ($images as $i => $img)
                            <img src="{{ $img->url }}"
                                alt="{{ $img->alt_text ?? $product->name }}"
                                x-show="active === {{ $i }}"
                                loading="lazy"
                                decoding="async"
                                @click="zoomed = false"
                                style="grid-area: 1 / 1;"
                                class="max-w-none w-auto h-auto scale-150 sm:scale-[1.8] select-none cursor-zoom-out">
                        @endforeach
                    </div>

                    {{-- Zoom hint (desktop) --}}
                    <span x-show="!zoomed" x-cloak
                          class="hidden sm:flex absolute bottom-3 left-1/2 -translate-x-1/2 items-center gap-1.5
                                 text-[11px] font-semibold text-white/80 bg-black/30 backdrop-blur-sm px-3 py-1 rounded-full pointer-events-none">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                        Click to zoom
                    </span>

                    @if ($images->count() > 1)
                        <button @click.stop="active = (active - 1 + count) % count"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full
                                       bg-black/25 hover:bg-black/45 text-white flex items-center justify-center transition z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button @click.stop="active = (active + 1) % count"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full
                                       bg-black/25 hover:bg-black/45 text-white flex items-center justify-center transition z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @endif
                </div>

                {{-- Thumbnail strip below modal image --}}
                @if ($images->count() > 1)
                    <div class="flex justify-center gap-2 mt-4 overflow-x-auto pb-1">
                        @foreach ($images as $i => $img)
                            <button wire:key="thumb-modal-{{ $i }}" @click="active = {{ $i }}; zoomed = false"
                                    class="w-14 h-14 rounded-xl overflow-hidden border-2 flex-shrink-0 transition-all"
                                    :class="active === {{ $i }}
                                        ? 'border-primary-400 shadow-md'
                                        : 'border-white/30 hover:border-white/60'">
                                <img src="{{ $img->url }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         DESCRIPTION / SPECIFICATIONS TABS
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($product->description || $product->attributes->isNotEmpty())
        <div class="mt-8 {{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl shadow-sm overflow-hidden"
             x-data="{ tab: '{{ $product->description ? 'description' : 'specs' }}' }">

            <div class="flex {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100 bg-gray-50/50' }} px-4 sm:px-8 pt-4 gap-1 overflow-x-auto">
                @if ($product->description)
                    <button @click="tab = 'description'"
                            :class="tab === 'description'
                                ? 'border-b-2 border-primary-600 text-primary-600 font-bold'
                                : 'border-b-2 border-transparent text-gray-500 font-semibold hover:text-gray-700'"
                            class="pb-3.5 px-2 text-xs tracking-widest uppercase transition-colors whitespace-nowrap">
                        Product Details
                    </button>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <button @click="tab = 'specs'"
                            :class="tab === 'specs'
                                ? 'border-b-2 border-primary-600 text-primary-600 font-bold'
                                : 'border-b-2 border-transparent text-gray-500 font-semibold hover:text-gray-700'"
                            class="pb-3.5 px-2 text-xs tracking-widest uppercase transition-colors whitespace-nowrap">
                        Specifications
                    </button>
                @endif
            </div>

            <div class="p-5 sm:p-8">
                @if ($product->description)
                    <div x-show="tab === 'description'"
                         x-transition:enter="transition-opacity duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="prose prose-sm sm:prose max-w-none {{ $theme === 'ocean' ? 'prose-invert text-white/80' : 'text-gray-600' }} leading-relaxed font-normal">
                        {!! $product->description !!}
                    </div>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <div x-show="tab === 'specs'"
                         x-transition:enter="transition-opacity duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($product->attributes as $attr)
                                <div class="flex items-center gap-4 {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-gray-50 border border-gray-100' }} rounded-xl px-4 py-3">
                                    <span class="text-xs font-bold {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-700' }} min-w-[110px] uppercase tracking-wide">{{ $attr->attribute_key }}</span>
                                    <span class="text-sm font-normal {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-600' }}">{{ $attr->attribute_value }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         FAQ SECTION
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($product->faqs->isNotEmpty())
        <div class="mt-8 {{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl shadow-sm overflow-hidden">
            <div class="p-5 sm:p-8">
                <h2 class="text-xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} tracking-tight mb-1">Frequently Asked Questions</h2>
                <p class="text-xs text-gray-400 mb-6">Answers to common questions about this product.</p>

                <div class="{{ $theme === 'ocean' ? 'divide-y divide-white/10 border-t border-white/15' : 'divide-y divide-gray-100 border-t border-gray-100' }}">
                    @foreach ($product->faqs as $faq)
                        <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }" class="py-1">
                            <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between gap-4 py-3.5 text-left group">
                                <span class="text-sm font-semibold {{ $theme === 'ocean' ? 'text-white/90' : 'text-gray-800' }} group-hover:text-primary-600 transition-colors">
                                    {{ $faq->question }}
                                </span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-200"
                                     :class="open ? 'rotate-180 text-primary-600' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="open" x-collapse x-cloak
                                 class="pb-4 pr-8 text-sm text-gray-500 leading-relaxed font-normal">
                                {{ $faq->answer }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         REVIEWS SECTION
    ══════════════════════════════════════════════════════════════════ --}}
    <div id="reviews" class="mt-8 {{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl shadow-sm overflow-hidden">
        <div class="p-5 sm:p-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-7">
                <div>
                    <h2 class="text-xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} tracking-tight">Customer Reviews</h2>
                    @if ($product->review_count > 0)
                        <p class="text-xs text-gray-400 mt-1 font-medium">
                            {{ $product->review_count }} verified review{{ $product->review_count !== 1 ? 's' : '' }}
                        </p>
                    @endif
                </div>
                <button wire:click="toggleReviewForm"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700
                               text-white text-xs font-semibold rounded-xl transition shadow-sm uppercase tracking-wide">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Write a Review
                </button>
            </div>

            {{-- Flash --}}
            @if (session()->has('review_submitted'))
                <div class="mb-5 px-4 py-3 bg-green-50 border border-green-200 text-green-700 text-sm font-semibold rounded-xl flex items-center gap-2"
                     x-data x-init="setTimeout(() => $el.remove(), 5000)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    {{ session('review_submitted') }}
                </div>
            @endif

            {{-- Rating overview --}}
            @if ($product->review_count > 0)
                <div class="flex flex-col sm:flex-row gap-6 mb-8 p-5 {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-gray-50 border border-gray-100' }} rounded-2xl">
                    <div class="text-center sm:border-r {{ $theme === 'ocean' ? 'sm:border-white/15' : 'sm:border-gray-200' }} sm:pr-6 flex-shrink-0">
                        <p class="text-5xl font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }} leading-none">{{ number_format($product->average_rating, 1) }}</p>
                        <div class="flex justify-center text-amber-400 text-xl my-2">
                            @for ($s = 1; $s <= 5; $s++)
                                <span>{{ $s <= round($product->average_rating) ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <p class="text-xs text-gray-400 font-medium">out of 5</p>
                    </div>
                    <div class="flex-1 space-y-2">
                        @foreach ($ratingBreakdown as $star => $count)
                            @php $pct = $product->review_count > 0 ? ($count / $product->review_count) * 100 : 0; @endphp
                            <div class="flex items-center gap-2.5">
                                <span class="text-xs font-semibold text-gray-500 w-3 text-right">{{ $star }}</span>
                                <span class="text-amber-400 text-xs">★</span>
                                <div class="flex-1 h-2 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-amber-400 rounded-full transition-all duration-700" style="width: {{ $pct }}%"></div>
                                </div>
                                <span class="text-xs text-gray-400 font-medium w-5 text-right">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Review form --}}
            <div x-data="{ open: @entangle('showReviewForm') }"
                 x-show="open"
                 x-transition:enter="transition duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak
                 class="mb-7 p-5 bg-primary-50/40 border border-primary-100 rounded-2xl">

                <h3 class="text-sm font-bold text-gray-900 mb-5 uppercase tracking-wide">Share Your Experience</h3>

                {{-- Star picker --}}
                <div class="mb-5" x-data="{ hover: 0 }">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-2">Your Rating</label>
                    <div class="flex gap-1 items-center">
                        @for ($s = 1; $s <= 5; $s++)
                            <button type="button"
                                    @mouseenter="hover = {{ $s }}"
                                    @mouseleave="hover = 0"
                                    wire:click="$set('reviewRating', {{ $s }})"
                                    class="text-3xl transition-transform hover:scale-110 focus:outline-none leading-none"
                                    :class="(hover || {{ $reviewRating }}) >= {{ $s }} ? 'text-amber-400' : 'text-gray-200'">★</button>
                        @endfor
                        @php $labels = [1=>'Poor',2=>'Fair',3=>'Good',4=>'Very Good',5=>'Excellent']; @endphp
                        <span class="ml-2 text-xs font-semibold text-gray-500 self-center">{{ $labels[$reviewRating] ?? '' }}</span>
                    </div>
                    @error('reviewRating') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Your Name *</label>
                        <input type="text" wire:model="reviewName"
                               class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition font-normal">
                        @error('reviewName') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Email <span class="normal-case font-normal text-gray-400">(private)</span></label>
                        <input type="email" wire:model="reviewEmail"
                               class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition font-normal">
                        @error('reviewEmail') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Review Title</label>
                    <input type="text" wire:model="reviewTitle" placeholder="Sum up your experience in a line"
                           class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition font-normal">
                </div>

                <div class="mb-5">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Your Review</label>
                    <textarea wire:model="reviewBody" rows="4" placeholder="Tell others what you think about this product…"
                              class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none font-normal"></textarea>
                </div>
                <div class="mb-5">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Add Photos (Max 5)</label>
                    <input type="file" wire:model="reviewImages" multiple accept="image/*"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 transition">

                    @if ($reviewImages)
                        <div class="flex gap-2 mt-3 flex-wrap">
                            @foreach ($reviewImages as $img)
                                <div class="relative w-16 h-16 rounded-lg overflow-hidden border border-gray-200 shadow-sm">
                                    <img src="{{ $img->temporaryUrl() }}" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @error('reviewImages') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    @error('reviewImages.*') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-2">
                    <button wire:click="submitReview" wire:loading.attr="disabled" wire:target="submitReview"
                            class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-xs font-bold rounded-xl transition shadow-sm uppercase tracking-wide">
                        <span wire:loading.remove wire:target="submitReview">Submit Review</span>
                        <span wire:loading wire:target="submitReview">Submitting…</span>
                    </button>
                    <button wire:click="toggleReviewForm"
                            class="px-5 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-500 text-xs font-semibold rounded-xl transition">
                        Cancel
                    </button>
                </div>
            </div>

            {{-- Review list --}}
            <div x-data="{ expandedReviews: false }" class="relative">
                @php
                    // Sort by rating (high to low) and reset array keys
                    $sortedReviews = $product->approvedReviews->sortByDesc('rating')->values();
                @endphp

                @forelse ($sortedReviews as $index => $review)
                    <div class="py-5 {{ !$loop->last ? 'border-b border-gray-100' : '' }} relative"
                         x-show="expandedReviews || {{ $index }} < 3"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         @if($index >= 3) x-cloak style="display: none;" @endif>

                        {{-- Fade overlay only on the 3rd item --}}
                        @if($index === 2 && $sortedReviews->count() > 3)
                            <div x-show="!expandedReviews" class="absolute bottom-0 left-0 w-full h-32 bg-gradient-to-t from-white via-white/90 to-transparent pointer-events-none z-10"></div>
                        @endif

                        <div class="flex items-start gap-3">

                            {{-- Avatar --}}
                            @if($review->avatar)
                                <img src="{{ asset($review->avatar) }}" alt="{{ $review->reviewer_name }}" class="w-9 h-9 rounded-full object-cover shadow-sm flex-shrink-0 border border-gray-100">
                            @else
                                <div class="w-9 h-9 rounded-full bg-primary-100 flex items-center justify-center flex-shrink-0">
                                    <span class="text-sm font-bold text-primary-700">{{ strtoupper(substr($review->reviewer_name, 0, 1)) }}</span>
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                {{-- Name, Verified Badge, and Date --}}
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-sm font-semibold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $review->reviewer_name }}</span>
                                    @if ($review->is_verified_purchase)
                                        <span class="text-[10px] font-bold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full uppercase tracking-wider">✓ Verified</span>
                                    @endif
                                    <span class="text-xs text-gray-400 ml-auto">{{ $review->created_at->diffForHumans() }}</span>
                                </div>

                                {{-- Star Rating --}}
                                <div class="flex text-amber-400 text-sm mb-2 leading-none gap-px">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <span>{{ $s <= $review->rating ? '★' : '☆' }}</span>
                                    @endfor
                                </div>

                                {{-- Title --}}
                                @if ($review->title)
                                    <p class="text-sm font-semibold {{ $theme === 'ocean' ? 'text-white/90' : 'text-gray-800' }} mb-1">{{ $review->title }}</p>
                                @endif

                                {{-- Body --}}
                                @if ($review->body)
                                    <p class="text-sm {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }} leading-relaxed font-normal">{{ $review->body }}</p>
                                @endif

                                {{-- Gallery Block --}}
                                @php $gallery = $review->getMedia('review_gallery'); @endphp
                                @if($gallery->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2" x-data="{ reviewModalOpen: false, activeImg: '' }">
                                        @foreach($gallery as $media)
                                            <button @click="activeImg = '{{ $media->getUrl() }}'; reviewModalOpen = true"
                                                    class="w-16 h-16 rounded-xl overflow-hidden border border-gray-200 hover:border-primary-400 transition-colors shadow-sm relative">
                                                <img src="{{ $media->getUrl() }}" alt="Review Image" class="w-full h-full object-cover">
                                            </button>
                                        @endforeach

                                        <template x-teleport="body">
                                            <div x-show="reviewModalOpen" style="display:none" x-cloak
                                                 class="fixed inset-0 z-[99999] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4">
                                                <button @click="reviewModalOpen = false" class="absolute top-5 right-5 text-white/70 hover:text-white">
                                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                                <img @click.away="reviewModalOpen = false" :src="activeImg" class="max-w-full max-h-[85vh] rounded-lg shadow-2xl">
                                            </div>
                                        </template>
                                    </div>
                                @endif

                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center">
                        <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        </div>
                        <p class="text-gray-400 text-sm">No reviews yet. Be the first to share your thoughts!</p>
                    </div>
                @endforelse

                {{-- See More / See Less Buttons --}}
                @if($sortedReviews->count() > 3)
                    <div class="text-center pt-2" x-show="!expandedReviews">
                        <button @click="expandedReviews = true"
                                class="px-6 py-2.5 bg-white border border-gray-200 text-gray-700 text-xs font-bold uppercase tracking-widest rounded-xl hover:bg-gray-50 transition shadow-sm relative z-20">
                            See All {{ $sortedReviews->count() }} Reviews
                        </button>
                    </div>
                    <div class="text-center pt-6" x-show="expandedReviews" x-cloak>
                        <button @click="expandedReviews = false; document.getElementById('reviews').scrollIntoView({behavior: 'smooth'})"
                                class="px-6 py-2.5 bg-gray-50 border border-gray-200 text-gray-500 text-xs font-bold uppercase tracking-widest rounded-xl hover:bg-gray-100 hover:text-gray-700 transition">
                            Show Less
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         RELATED PRODUCTS
    ══════════════════════════════════════════════════════════════════ --}}
    {{-- Social proof (customer comment screenshots). Hidden when none are uploaded. --}}
    @include('livewire.shop.partials.social-proof', ['product' => $product])

    @if ($related->isNotEmpty())
        <div class="mt-12">
            <div class="flex items-end justify-between mb-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} tracking-tight">You Might Also Like</h2>
                    <p class="text-xs text-gray-400 mt-1">Similar products from {{ $product->category?->name }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 sm:gap-5">
                @foreach ($related as $relatedProduct)
                    @include('livewire.shop.partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         RECENTLY VIEWED
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($recentlyViewed->isNotEmpty())
        <div class="mt-12">
            <div class="mb-5">
                <h2 class="text-xl sm:text-2xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} tracking-tight">Recently Viewed</h2>
                <p class="text-xs text-gray-400 mt-1">Pick up where you left off</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 sm:gap-4">
                @foreach ($recentlyViewed as $viewed)
                    @include('livewire.shop.partials.product-card', ['product' => $viewed])
                @endforeach
            </div>
        </div>
    @endif
    <script>
    function fireViewContent() {
        if (window.trackEvent) {
            window.trackEvent('view_item', {
                content_ids: ['{{ $product->id }}'],
                content_type: 'product',
                value: {{ $effectivePrice }},
                currency: 'BDT'
            });
        }
    }
    document.addEventListener('DOMContentLoaded', fireViewContent);
    document.addEventListener('livewire:navigated', fireViewContent);
    </script>

</div>{{-- /x-data wrapper --}}
@endif
</div>

<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- ── Breadcrumb ───────────────────────────────────────────────────── --}}
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500 mb-8 font-medium overflow-x-auto whitespace-nowrap pb-2">
        <a href="{{ route('home') }}" class="hover:text-primary-600 transition-colors">Home</a>
        <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('shop') }}" class="hover:text-primary-600 transition-colors">Shop</a>
        @if ($product->category)
            <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('category', $product->category->slug) }}" class="hover:text-primary-600 transition-colors">{{ $product->category->name }}</a>
        @endif
        <svg class="w-3.5 h-3.5 text-gray-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-gray-900 font-bold truncate">{{ $product->name }}</span>
    </nav>

    {{-- ── Main Product Section ─────────────────────────────────────────── --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-0">

            {{-- ── Image Gallery ─────────────────────────────────────────── --}}
            <div class="relative bg-gray-50/50 border-b lg:border-b-0 lg:border-r border-gray-100 p-6 sm:p-8"
                 x-data="{ active: {{ $activeImageIndex }} }">

                {{-- Main image --}}
                @php $images = $product->images; @endphp

                @if ($images->isNotEmpty())
                    <div class="relative overflow-hidden rounded-2xl bg-white border border-gray-100 flex items-center justify-center min-h-[300px] sm:min-h-[420px] group">
                        @foreach ($images as $i => $img)
                            <img src="{{ $img->url }}"
                                 alt="{{ $img->alt_text ?? $product->name }}"
                                 x-show="active === {{ $i }}"
                                 x-transition:enter="transition opacity duration-300"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100"
                                 class="max-w-full max-h-[420px] object-contain p-4 group-hover:scale-105 transition-transform duration-500">
                        @endforeach

                        {{-- Prev / Next arrows (only when > 1 image) --}}
                        @if ($images->count() > 1)
                            <button @click="active = (active - 1 + {{ $images->count() }}) % {{ $images->count() }}"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 border border-gray-200 shadow-sm flex items-center justify-center text-gray-600 hover:text-primary-600 hover:border-primary-200 transition z-10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button @click="active = (active + 1) % {{ $images->count() }}"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 border border-gray-200 shadow-sm flex items-center justify-center text-gray-600 hover:text-primary-600 hover:border-primary-200 transition z-10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        @endif
                    </div>

                    {{-- Thumbnail strip --}}
                    @if ($images->count() > 1)
                        <div class="flex gap-2 mt-4 overflow-x-auto pb-1">
                            @foreach ($images as $i => $img)
                                <button @click="active = {{ $i }}"
                                        class="flex-shrink-0 w-16 h-16 rounded-xl overflow-hidden border-2 transition-all"
                                        :class="active === {{ $i }} ? 'border-primary-500 shadow-md' : 'border-gray-200 hover:border-gray-400'">
                                    <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? '' }}"
                                         class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    {{-- Fallback placeholder --}}
                    <div class="flex items-center justify-center min-h-[300px] sm:min-h-[420px]">
                        <div class="w-48 h-48 bg-gray-100 rounded-full flex items-center justify-center border border-gray-200/50">
                            <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                @endif

                {{-- Badges --}}
                <div class="absolute top-5 left-5 flex flex-col gap-2">
                    @if ($product->is_featured)
                        <span class="bg-yellow-400 text-yellow-900 text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm uppercase tracking-wider">Featured</span>
                    @endif
                    @if ($product->discount_price)
                        <span class="bg-red-500 text-white text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm tracking-wider">
                            -{{ $product->discount_percent }}% OFF
                        </span>
                    @endif
                </div>
            </div>

            {{-- ── Product Info ──────────────────────────────────────────── --}}
            <div class="p-6 sm:p-10 lg:p-12 flex flex-col justify-center">

                {{-- Category --}}
                @if ($product->category)
                    <a href="{{ route('category', $product->category->slug) }}"
                       class="text-xs font-bold tracking-wider text-primary-600 uppercase hover:text-primary-800 mb-3 inline-block transition-colors">
                        {{ $product->category->name }}
                    </a>
                @endif

                {{-- Name --}}
                <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mb-3 tracking-tight leading-tight">
                    {{ $product->name }}
                </h1>

                {{-- Rating summary --}}
                @if ($product->review_count > 0)
                    <div class="flex items-center gap-2 mb-4">
                        <div class="flex text-amber-400 text-lg leading-none">
                            @for ($s = 1; $s <= 5; $s++)
                                @if ($s <= floor($product->average_rating))
                                    <span>★</span>
                                @elseif ($s - $product->average_rating < 1 && $s - $product->average_rating > 0)
                                    <span class="opacity-50">★</span>
                                @else
                                    <span class="text-gray-300">★</span>
                                @endif
                            @endfor
                        </div>
                        <span class="text-sm font-bold text-gray-700">{{ $product->average_rating }}</span>
                        <a href="#reviews" class="text-xs text-gray-500 hover:text-primary-600 transition font-medium">
                            ({{ $product->review_count }} review{{ $product->review_count !== 1 ? 's' : '' }})
                        </a>
                    </div>
                @endif

                {{-- Short Description --}}
                @if ($product->short_description)
                    <p class="text-gray-500 text-base leading-relaxed mb-6">{{ $product->short_description }}</p>
                @endif

                {{-- Price --}}
                <div class="flex items-baseline gap-3 mb-6">
                    <span class="text-4xl font-extrabold text-gray-900 tracking-tight">
                        ৳{{ number_format($this->effectivePrice, 2) }}
                    </span>
                    @if ($product->discount_price && !$selectedVariantId)
                        <span class="text-lg font-medium text-gray-400 line-through decoration-gray-300">
                            ৳{{ number_format($product->base_price, 2) }}
                        </span>
                        <span class="bg-green-50 text-green-700 text-xs font-bold px-2.5 py-1 rounded-md ml-2 border border-green-100">
                            Save ৳{{ number_format($product->base_price - $product->discount_price, 2) }}
                        </span>
                    @endif
                </div>

                {{-- Stock indicator --}}
                <div class="mb-6">
                    @if ($product->isOutOfStock())
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold text-red-600">
                            <span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span> Out of Stock
                        </span>
                    @elseif ($product->isLowStock())
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold text-amber-600">
                            <span class="w-2 h-2 rounded-full bg-amber-400 inline-block animate-pulse"></span>
                            Only {{ $product->stock_quantity }} left!
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold text-green-600">
                            <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span> In Stock
                        </span>
                    @endif
                </div>

                {{-- Variants --}}
                @if ($product->variants->isNotEmpty())
                    @foreach ($product->variants->groupBy('attribute_name') as $attrName => $variants)
                        <div class="mb-6">
                            <p class="text-sm font-bold text-gray-900 mb-3">{{ $attrName }}</p>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach ($variants as $variant)
                                    <button wire:click="selectVariant({{ $variant->id }})"
                                            @class([
                                                'px-4 py-2 rounded-xl text-sm font-bold transition-all duration-200 border-2',
                                                'border-primary-600 bg-primary-50 text-primary-700 shadow-sm' => $selectedVariantId === $variant->id,
                                                'border-gray-200 bg-white text-gray-400 line-through cursor-not-allowed opacity-60' => $variant->stock_quantity <= 0,
                                                'border-gray-200 bg-white text-gray-600 hover:border-primary-300' => $selectedVariantId !== $variant->id && $variant->stock_quantity > 0,
                                            ])
                                            @if ($variant->stock_quantity <= 0) disabled @endif>
                                        {{ $variant->attribute_value }}
                                        @if ($variant->price_adjustment != 0)
                                            <span class="text-xs ml-1 {{ $variant->price_adjustment > 0 ? 'text-gray-500' : 'text-green-600' }}">
                                                ({{ $variant->price_adjustment > 0 ? '+' : '' }}৳{{ number_format($variant->price_adjustment, 0) }})
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif

                {{-- Quantity --}}
                <div class="mb-8">
                    <p class="text-sm font-bold text-gray-900 mb-3">Quantity</p>
                    <div class="flex items-center w-max bg-gray-50 border border-gray-200 rounded-xl p-1">
                        <button wire:click="decrementQty"
                                class="w-10 h-10 rounded-lg flex items-center justify-center text-gray-600 hover:bg-white hover:text-primary-600 hover:shadow-sm transition-all font-medium text-lg">−</button>
                        <span class="w-12 text-center text-base font-extrabold text-gray-900">{{ $quantity }}</span>
                        <button wire:click="incrementQty"
                                class="w-10 h-10 rounded-lg flex items-center justify-center text-gray-600 hover:bg-white hover:text-primary-600 hover:shadow-sm transition-all font-medium text-lg">+</button>
                    </div>
                </div>

                {{-- Cart flash --}}
                @if (session()->has('cart_success'))
                    <div class="mb-4 px-4 py-2.5 bg-green-50 border border-green-200 text-green-700 text-sm font-bold rounded-xl"
                         x-data x-init="setTimeout(() => $el.remove(), 3000)">
                        ✓ {{ session('cart_success') }}
                    </div>
                @endif

                {{-- Action Buttons --}}
                <div class="flex gap-3 mb-6">
                    <button wire:click="addToCart"
                            wire:loading.attr="disabled" wire:target="addToCart"
                            @if($product->isOutOfStock()) disabled @endif
                            class="relative flex-1 flex items-center justify-center gap-2 bg-primary-50 hover:bg-primary-100 disabled:opacity-60 disabled:cursor-not-allowed text-primary-700 font-extrabold px-3 py-3 sm:px-6 sm:py-4 rounded-xl transition duration-300 text-sm sm:text-base overflow-hidden">
                        <span wire:loading.remove wire:target="addToCart" class="flex items-center gap-2">
                            <svg class="w-5 h-5 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            Add to Cart
                        </span>
                        <span wire:loading wire:target="addToCart" class="flex items-center gap-2">
                            <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Adding…
                        </span>
                    </button>
                    <button wire:click="buyNow"
                            @if($product->isOutOfStock()) disabled @endif
                            class="flex-1 flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-extrabold px-3 py-3 sm:px-6 sm:py-4 rounded-xl shadow-md hover:shadow-lg transition duration-300 transform hover:-translate-y-0.5 text-sm sm:text-base">
                        <svg class="w-5 h-5 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Buy Now
                    </button>
                    {{-- Wishlist --}}
                    <button wire:click="toggleWishlist"
                        title="{{ $this->isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                        class="w-14 flex-shrink-0 hidden sm:flex items-center justify-center rounded-xl border-2 transition
                            {{ $this->isWishlisted
                                ? 'border-red-400 bg-red-50 text-red-500'
                                : 'border-gray-200 bg-white text-gray-400 hover:border-red-300 hover:text-red-400' }}">
                        <svg class="w-6 h-6"
                            fill="{{ $this->isWishlisted ? 'currentColor' : 'none' }}"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682
                                    a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318
                                    a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </button>
                </div>
                {{-- Wishlist — mobile only, OUTSIDE the flex row --}}
                <button wire:click="toggleWishlist"
                    class="sm:hidden w-full flex items-center justify-center gap-2 mb-6
                           py-3 rounded-xl border-2 font-bold text-sm transition
                           {{ $this->isWishlisted
                               ? 'border-red-400 bg-red-50 text-red-500'
                               : 'border-gray-200 text-gray-500 hover:border-red-300 hover:text-red-400' }}">
                    <svg class="w-5 h-5"
                         fill="{{ $this->isWishlisted ? 'currentColor' : 'none' }}"
                         stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682
                                 a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318
                                 a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    {{ $this->isWishlisted ? 'Remove from Wishlist' : 'Add to Wishlist' }}
                </button>

                {{-- ── Share Buttons ─────────────────────────────────── --}}
                @php $shareUrl = urlencode(request()->fullUrl()); $shareTitle = urlencode($product->name); @endphp
                <div class="flex items-center gap-3 mb-6" x-data="{ copied: false }">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Share:</span>

                    {{-- Facebook --}}
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                       target="_blank" rel="noopener noreferrer"
                       class="w-9 h-9 rounded-xl flex items-center justify-center bg-[#1877F2] text-white hover:opacity-90 transition shadow-sm">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.413c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
                    </a>

                    {{-- Twitter / X --}}
                    <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}"
                       target="_blank" rel="noopener noreferrer"
                       class="w-9 h-9 rounded-xl flex items-center justify-center bg-black text-white hover:opacity-80 transition shadow-sm">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>

                    {{-- WhatsApp --}}
                    <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}"
                       target="_blank" rel="noopener noreferrer"
                       class="w-9 h-9 rounded-xl flex items-center justify-center bg-[#25D366] text-white hover:opacity-90 transition shadow-sm">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    </a>

                    {{-- Copy link --}}
                    <button @click="navigator.clipboard.writeText('{{ request()->fullUrl() }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            class="w-9 h-9 rounded-xl flex items-center justify-center bg-gray-100 text-gray-600 hover:bg-gray-200 transition shadow-sm relative"
                            :title="copied ? 'Copied!' : 'Copy link'">
                        <svg x-show="!copied" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <svg x-show="copied" x-cloak class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span x-show="copied" x-cloak
                              class="absolute -top-8 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-[10px] font-bold px-2 py-1 rounded-md whitespace-nowrap">
                            Copied!
                        </span>
                    </button>
                </div>

                {{-- Tags --}}
                @if ($product->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mb-6">
                        @foreach ($product->tags as $tag)
                            <span class="text-xs font-medium bg-gray-100 text-gray-600 px-3 py-1.5 rounded-md hover:bg-gray-200 transition-colors cursor-default">
                                #{{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Trust Badges --}}
                <div class="border-t border-gray-100 pt-6 grid grid-cols-3 gap-4">
                    @foreach([['🚚','Fast Delivery'],['🔒','Secure Payment'],['🔄','Easy Returns']] as [$icon,$label])
                        <div class="text-center bg-gray-50/50 rounded-xl p-3 border border-gray-100">
                            <span class="text-2xl block mb-1.5">{{ $icon }}</span>
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ── Description / Specs tabs ─────────────────────────────────────── --}}
    @if ($product->description || $product->attributes->isNotEmpty())
        <div class="mt-10 bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden"
             x-data="{ tab: '{{ $product->description ? 'description' : 'specs' }}' }">

            <div class="flex border-b border-gray-100 bg-gray-50/30 px-4 sm:px-8 pt-4 gap-6 overflow-x-auto">
                @if ($product->description)
                    <button @click="tab = 'description'"
                            :class="tab === 'description' ? 'border-b-2 border-primary-600 text-primary-600 font-extrabold' : 'border-b-2 border-transparent text-gray-500 font-bold hover:text-gray-700'"
                            class="pb-4 text-sm tracking-wide uppercase transition-colors whitespace-nowrap">
                        Description
                    </button>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <button @click="tab = 'specs'"
                            :class="tab === 'specs' ? 'border-b-2 border-primary-600 text-primary-600 font-extrabold' : 'border-b-2 border-transparent text-gray-500 font-bold hover:text-gray-700'"
                            class="pb-4 text-sm tracking-wide uppercase transition-colors whitespace-nowrap">
                        Specifications
                    </button>
                @endif
            </div>

            <div class="p-6 sm:p-10">
                @if ($product->description)
                    <div x-show="tab === 'description'"
                         x-transition:enter="transition opacity duration-300"
                         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                         class="prose prose-sm sm:prose-base max-w-none text-gray-600 leading-relaxed font-medium">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                @endif
                @if ($product->attributes->isNotEmpty())
                    <div x-show="tab === 'specs'"
                         x-transition:enter="transition opacity duration-300"
                         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($product->attributes as $attr)
                                <div class="flex items-center gap-4 bg-gray-50/80 border border-gray-100 rounded-xl px-5 py-3.5">
                                    <span class="text-sm font-bold text-gray-900 min-w-[120px]">{{ $attr->attribute_key }}</span>
                                    <span class="text-sm font-medium text-gray-600">{{ $attr->attribute_value }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         ── Reviews Section
    ══════════════════════════════════════════════════════════════════════ --}}
    <div id="reviews" class="mt-10 bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 sm:p-10">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                <div>
                    <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">Customer Reviews</h2>
                    @if ($product->review_count > 0)
                        <p class="text-sm text-gray-500 mt-1 font-medium">
                            {{ $product->review_count }} verified review{{ $product->review_count !== 1 ? 's' : '' }}
                        </p>
                    @endif
                </div>
                <button wire:click="toggleReviewForm"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Write a Review
                </button>
            </div>

            {{-- Review submitted flash --}}
            @if (session()->has('review_submitted'))
                <div class="mb-6 px-4 py-3 bg-green-50 border border-green-200 text-green-700 text-sm font-bold rounded-xl"
                     x-data x-init="setTimeout(() => $el.remove(), 5000)">
                    ✓ {{ session('review_submitted') }}
                </div>
            @endif

            {{-- Rating overview (only when reviews exist) --}}
            @if ($product->review_count > 0)
                <div class="flex flex-col sm:flex-row gap-8 mb-10 p-6 bg-gray-50/60 rounded-2xl border border-gray-100">
                    {{-- Big score --}}
                    <div class="text-center sm:border-r sm:border-gray-200 sm:pr-8 flex-shrink-0">
                        <p class="text-6xl font-extrabold text-gray-900 leading-none">{{ number_format($product->average_rating, 1) }}</p>
                        <div class="flex justify-center text-amber-400 text-2xl my-2">
                            @for ($s = 1; $s <= 5; $s++)
                                <span>{{ $s <= round($product->average_rating) ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <p class="text-xs text-gray-500 font-medium">out of 5</p>
                    </div>
                    {{-- Breakdown bars --}}
                    <div class="flex-1 space-y-2">
                        @foreach ($ratingBreakdown as $star => $count)
                            @php $pct = $product->review_count > 0 ? ($count / $product->review_count) * 100 : 0; @endphp
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold text-gray-600 w-4 text-right">{{ $star }}</span>
                                <span class="text-amber-400 text-sm">★</span>
                                <div class="flex-1 h-2.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-amber-400 rounded-full transition-all duration-700"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                                <span class="text-xs text-gray-500 font-medium w-6 text-right">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ── Review Form ──────────────────────────────────────────── --}}
            <div x-data="{ open: @entangle('showReviewForm') }"
                 x-show="open"
                 x-transition:enter="transition duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak
                 class="mb-8 p-6 bg-primary-50/50 border border-primary-100 rounded-2xl">

                <h3 class="text-base font-extrabold text-gray-900 mb-5">Share Your Experience</h3>

                {{-- Star picker --}}
                <div class="mb-5" x-data="{ hover: 0 }">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-2">Your Rating</label>
                    <div class="flex gap-1">
                        @for ($s = 1; $s <= 5; $s++)
                            <button type="button"
                                    @mouseenter="hover = {{ $s }}"
                                    @mouseleave="hover = 0"
                                    wire:click="$set('reviewRating', {{ $s }})"
                                    class="text-3xl transition-transform hover:scale-110 focus:outline-none leading-none"
                                    :class="(hover || {{ $this->reviewRating }}) >= {{ $s }} ? 'text-amber-400' : 'text-gray-300'">★</button>
                        @endfor
                        <span class="ml-2 text-sm font-bold text-gray-600 self-center">
                            @php $labels = [1=>'Poor',2=>'Fair',3=>'Good',4=>'Very Good',5=>'Excellent']; @endphp
                            {{ $labels[$reviewRating] ?? '' }}
                        </span>
                    </div>
                    @error('reviewRating') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Your Name *</label>
                        <input type="text" wire:model="reviewName"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('reviewName') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Email <span class="text-gray-400 normal-case font-normal">(private)</span></label>
                        <input type="email" wire:model="reviewEmail"
                               class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                        @error('reviewEmail') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Review Title</label>
                    <input type="text" wire:model="reviewTitle" placeholder="Sum up your experience in a line"
                           class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition">
                </div>

                <div class="mb-5">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Review</label>
                    <textarea wire:model="reviewBody" rows="4"
                              placeholder="Tell others what you think about this product…"
                              class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition resize-none"></textarea>
                </div>

                <div class="flex gap-3">
                    <button wire:click="submitReview"
                            wire:loading.attr="disabled" wire:target="submitReview"
                            class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <span wire:loading.remove wire:target="submitReview">Submit Review</span>
                        <span wire:loading wire:target="submitReview">Submitting…</span>
                    </button>
                    <button wire:click="toggleReviewForm"
                            class="px-6 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-600 text-sm font-bold rounded-xl transition">
                        Cancel
                    </button>
                </div>
            </div>

            {{-- ── Review list ──────────────────────────────────────────── --}}
            @forelse ($product->approvedReviews as $review)
                <div class="py-6 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                    <div class="flex items-start gap-4">
                        {{-- Avatar --}}
                        <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center flex-shrink-0">
                            <span class="text-sm font-extrabold text-primary-700">
                                {{ strtoupper(substr($review->reviewer_name, 0, 1)) }}
                            </span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="text-sm font-bold text-gray-900">{{ $review->reviewer_name }}</span>
                                @if ($review->is_verified_purchase)
                                    <span class="text-[10px] font-bold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full uppercase tracking-wider">
                                        ✓ Verified Purchase
                                    </span>
                                @endif
                                <span class="text-xs text-gray-400 font-medium ml-auto">
                                    {{ $review->created_at->diffForHumans() }}
                                </span>
                            </div>
                            <div class="flex text-amber-400 text-base mb-2 leading-none">
                                @for ($s = 1; $s <= 5; $s++)
                                    <span>{{ $s <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            @if ($review->title)
                                <p class="text-sm font-bold text-gray-800 mb-1">{{ $review->title }}</p>
                            @endif
                            @if ($review->body)
                                <p class="text-sm text-gray-600 leading-relaxed font-medium">{{ $review->body }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </div>
                    <p class="text-gray-500 font-medium text-sm">No reviews yet. Be the first to share your thoughts!</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── Related Products ─────────────────────────────────────────────── --}}
    @if ($related->isNotEmpty())
        <div class="mt-16">
            <div class="flex items-end justify-between mb-8">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">You Might Also Like</h2>
                    <p class="text-sm sm:text-base text-gray-500 mt-2">Similar products from {{ $product->category?->name }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 sm:gap-6">
                @foreach ($related as $relatedProduct)
                    @include('livewire.shop.partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Recently Viewed ──────────────────────────────────────────────── --}}
    @if ($this->recentlyViewed->isNotEmpty())
        <div class="mt-16">
            <div class="mb-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Recently Viewed</h2>
                <p class="text-sm text-gray-500 mt-2 font-medium">Pick up where you left off</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4 sm:gap-5">
                @foreach ($this->recentlyViewed as $viewed)
                    <a href="{{ route('product.detail', $viewed->slug) }}"
                       class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-primary-100 transition-all duration-300 overflow-hidden flex flex-col">
                        @php
                            $vImg = $viewed->images->firstWhere('is_primary', true)?->url
                                 ?? $viewed->images->first()?->url;
                        @endphp
                        <div class="aspect-square bg-gray-50 flex items-center justify-center overflow-hidden">
                            @if ($vImg)
                                <img src="{{ $vImg }}" alt="{{ $viewed->name }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>
                        <div class="p-3">
                            <p class="text-xs font-bold text-gray-800 truncate group-hover:text-primary-600 transition-colors">
                                {{ $viewed->name }}
                            </p>
                            <p class="text-xs font-bold text-primary-600 mt-1">
                                ৳{{ number_format($viewed->selling_price, 2) }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>

<div>
@if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    @include('livewire.shop.themes.caravan.home')
@else
<div>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        .scrollbar-none::-webkit-scrollbar { display: none; }
        .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }

        @keyframes bounce-x {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(4px); }
        }
        .animate-bounce-x { animation: bounce-x 1.2s ease-in-out infinite; }
    </style>
    {{-- Hero Banner Slider --}}
    @php
        // Same setting key used by the layout (components/layouts/shop.blade.php)
        // and the product card partial — kept consistent across all three.
        $theme = \App\Models\Setting::get('store_theme', 'indigo');

        $activeBanners = $banners->where('is_active', true)->sortBy('sort_order')->values();
        $sliderBanners = $activeBanners->where('banner_type', 'slider')->values();
        $side1 = $activeBanners->where('banner_type', 'side')->values()->get(0);
        $side2 = $activeBanners->where('banner_type', 'side')->values()->get(1);
    @endphp

    <section class="w-full {{ $theme === 'ocean' ? '' : 'bg-white' }} py-2">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col lg:grid lg:grid-cols-4 lg:h-[460px] gap-3">

                {{-- ===== SLIDER ===== --}}
                <div class="lg:col-span-3 col-span-4 relative rounded-2xl overflow-hidden bg-gray-800 group lg:h-full"
                    x-data="{
                        current: 0,
                        total: {{ max($sliderBanners->count(), 1) }},
                        timer: null,
                        start() { this.timer = setInterval(() => { this.current = (this.current + 1) % this.total; }, 5000); },
                        pause() { clearInterval(this.timer); },
                        go(i) { this.current = i; }
                    }"
                    x-init="start()"
                    @mouseenter="pause()"
                    @mouseleave="start()">

                    {{-- Aspect ratio box: mobile = 16:7, desktop handled by grid height --}}
                    <div class="relative w-full lg:hidden" style="padding-bottom: 43.75%;">
                        {{-- mobile spacer only --}}
                    </div>

                    @forelse ($sliderBanners as $i => $banner)
                        <div x-show="current === {{ $i }}"
                            x-transition:enter="transition-opacity duration-700 ease-in-out"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition-opacity duration-700 ease-in-out"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="absolute inset-0">

                            @if($banner->getFirstMediaUrl('banners'))
                                <img src="{{ $banner->getFirstMediaUrl('banners') }}"
                                    class="absolute inset-0 w-full h-full object-cover object-center"
                                    alt="{{ $banner->title }}">
                            @endif

                            @if($banner->title || $banner->link_url)
                                <div class="absolute inset-0 bg-gradient-to-r from-black/50 via-black/10 to-transparent flex items-center px-6 sm:px-10">
                                    <div class="text-white">
                                        @if($banner->title)
                                            <h2 class="text-xl sm:text-3xl lg:text-4xl xl:text-5xl font-extrabold leading-tight drop-shadow-lg max-w-md">
                                                {{ $banner->title }}
                                            </h2>
                                        @endif
                                        @if($banner->link_url)
                                            <a href="{{ $banner->link_url }}"
                                            class="mt-3 sm:mt-4 inline-flex items-center gap-2 bg-white text-gray-900 font-bold px-4 py-2 sm:px-6 sm:py-2.5 rounded-full text-xs sm:text-sm hover:bg-primary-500 hover:text-white transition shadow-lg">
                                                Shop Now →
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif

                        </div>
                    @empty
                        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-primary-800 to-gray-900">
                            <div class="text-center text-white px-6">
                                <h2 class="text-2xl sm:text-4xl font-extrabold mb-3">Welcome to Our Store</h2>
                                <p class="text-primary-200 mb-6">Discover amazing products at great prices.</p>
                                <a href="{{ route('shop') }}"
                                class="inline-block bg-white text-primary-700 font-bold px-7 py-3 rounded-full text-sm hover:bg-gray-100 transition shadow-lg">
                                    Explore Products
                                </a>
                            </div>
                        </div>
                    @endforelse

                    {{-- Dots --}}
                    @if($sliderBanners->count() > 1)
                        <div class="absolute bottom-3 sm:bottom-4 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                            @foreach($sliderBanners as $i => $b)
                                <button @click="go({{ $i }})"
                                        class="rounded-full transition-all duration-300 focus:outline-none"
                                        :class="current === {{ $i }} ? 'w-7 h-2.5 bg-white' : 'w-2.5 h-2.5 bg-white/40 hover:bg-white/70'">
                                </button>
                            @endforeach
                        </div>

                        {{-- Arrows --}}
                        <button @click="current = (current - 1 + total) % total"
                                class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/60 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <button @click="current = (current + 1) % total"
                                class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/60 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @endif

                </div>

                {{-- ===== SIDE BANNERS: 2-col on mobile, stacked on desktop ===== --}}
                <div class="lg:col-span-1 hidden lg:grid grid-cols-2 lg:grid-cols-1 gap-3 lg:h-full">
                    @foreach([$side1, $side2] as $sideBanner)
                        <div class="relative rounded-2xl overflow-hidden {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-gray-100' }} group lg:h-full">

                            {{-- Aspect ratio spacer for mobile only --}}
                            <div class="lg:hidden w-full" style="padding-bottom: 75%;"></div>

                            @if($sideBanner)
                                @if($sideBanner->getFirstMediaUrl('banners'))
                                    <img src="{{ $sideBanner->getFirstMediaUrl('banners') }}"
                                        class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-105"
                                        alt="{{ $sideBanner->title }}">
                                @endif

                                @if($sideBanner->title || $sideBanner->link_url)
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/55 to-transparent flex flex-col justify-end p-3 sm:p-4">
                                        @if($sideBanner->title)
                                            <h3 class="text-white font-extrabold text-xs sm:text-sm leading-tight drop-shadow line-clamp-2">
                                                {{ $sideBanner->title }}
                                            </h3>
                                        @endif
                                        @if($sideBanner->link_url)
                                            <a href="{{ $sideBanner->link_url }}"
                                            class="mt-1.5 self-start bg-white text-gray-900 text-[10px] sm:text-[11px] font-bold px-3 py-1 rounded-full hover:bg-primary-500 hover:text-white transition shadow">
                                                View →
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-gray-300 gap-2">
                                    <svg class="w-6 h-6 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-[10px] font-bold uppercase tracking-wider opacity-40">No Banner</span>
                                </div>
                            @endif
                        </div>
                    @endforeach

                </div>

            </div>
        </div>
    </section>

    {{-- Trust Badges / Features --}}
    <section class="{{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-white border-y border-gray-100' }}">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['icon' => 'ti-truck-delivery', 'title' => 'Free Delivery',    'sub' => 'On orders over ৳999',   'color' => 'text-blue-600',   'bg' => 'bg-blue-50'],
                    ['icon' => 'ti-refresh',         'title' => 'Easy Returns',     'sub' => '7-day return policy',   'color' => 'text-violet-600', 'bg' => 'bg-violet-50'],
                    ['icon' => 'ti-shield-check',    'title' => 'Secure Payment',   'sub' => '100% safe checkout',    'color' => 'text-green-600',  'bg' => 'bg-green-50'],
                    ['icon' => 'ti-headset',         'title' => '24/7 Support',     'sub' => 'Always here to help',   'color' => 'text-amber-600',  'bg' => 'bg-amber-50'],
                ] as $i => $badge)
                    <div class="group flex items-center gap-3.5 px-5 py-6
                                {{ $i !== 3 ? ($theme === 'ocean' ? 'border-r border-white/15' : 'border-r border-gray-100') : '' }}
                                {{ $i >= 2 ? ($theme === 'ocean' ? 'border-t border-white/15 lg:border-t-0' : 'border-t border-gray-100 lg:border-t-0') : '' }}
                                {{ $theme === 'ocean' ? 'hover:bg-white/5' : 'hover:bg-gray-50/60' }} transition-colors duration-200">

                        {{-- Icon --}}
                        <div class="w-10 h-10 {{ $badge['bg'] }} rounded-xl flex items-center justify-center
                                    flex-shrink-0 group-hover:scale-105 transition-transform duration-200">
                            <i class="ti {{ $badge['icon'] }} {{ $badge['color'] }} text-xl"></i>
                        </div>

                        {{-- Text --}}
                        <div class="min-w-0">
                            <p class="text-sm font-semibold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-800' }} leading-tight truncate">{{ $badge['title'] }}</p>
                            <p class="text-[11px] {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-400' }} font-medium mt-0.5 truncate">{{ $badge['sub'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Categories Section --}}
    @if ($categories->isNotEmpty())
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">

        {{-- Header --}}
        {{-- Section Title Pattern --}}
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-base sm:text-lg font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }}">Shop by Category</h2>
                <div class="w-8 h-0.5 bg-primary-500 rounded-full mt-1"></div>
            </div>
            <a href="{{ route('shop') }}"
            class="text-[11px] font-bold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} hover:text-primary-600
                    uppercase tracking-widest transition-colors flex items-center gap-1">
                See All
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        {{-- Strip with arrows --}}
        <div class="relative"
            x-data="{ el: null }"
            x-init="el = $el.querySelector('.cat-scroll')">

            {{-- Left arrow --}}
            <button @click="el.scrollBy({ left: -240, behavior: 'smooth' })"
                    class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-3 z-10
                        w-8 h-8 rounded-full {{ $theme === 'ocean' ? 'glass-water-subtle text-white/70' : 'bg-white border border-gray-200 text-gray-500' }} shadow-md
                        flex items-center justify-center
                        hover:text-primary-600 hover:border-primary-300 hover:shadow-lg
                        transition-all duration-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>

            {{-- Scrollable strip --}}
            <div class="cat-scroll flex gap-2.5 overflow-x-auto scrollbar-none snap-x snap-mandatory
                        -mx-4 px-4 sm:mx-0 sm:px-0 pb-1">
                @foreach ($categories->whereNull('parent_id') as $cat)
                    @php
                        $img   = $cat->image ? Storage::url($cat->image) : null;
                        $count = ($cat->products_count ?? 0) + $cat->children->sum('products_count');
                    @endphp
                    <a href="{{ route('category', $cat->slug) }}"
                    class="group flex-shrink-0 snap-start flex flex-col items-center gap-2
                            w-[88px] sm:w-[100px]
                            {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-white border border-gray-100' }} rounded-2xl
                            px-2 py-3
                            hover:border-primary-200 hover:shadow-[0_4px_16px_rgba(0,0,0,0.07)]
                            transition-all duration-300">

                        {{-- Image --}}
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden flex-shrink-0
                                    bg-gray-50 ring-2 ring-transparent
                                    group-hover:ring-primary-200 transition-all duration-300">
                            @if ($img)
                                <img src="{{ $img }}" alt="{{ $cat->name }}"
                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            @else
                                <div class="w-full h-full bg-primary-50 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>

                        {{-- Name --}}
                        <div class="text-center w-full">
                            <p class="text-[11px] sm:text-xs font-semibold {{ $theme === 'ocean' ? 'text-white/85' : 'text-gray-700' }}
                                    group-hover:text-primary-600 transition-colors
                                    leading-tight line-clamp-2">
                                {{ $cat->name }}
                            </p>
                            @if ($count > 0)
                                <p class="text-[10px] {{ $theme === 'ocean' ? 'text-white/40' : 'text-gray-400' }} mt-0.5">{{ $count }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Right arrow --}}
            <button @click="el.scrollBy({ left: 240, behavior: 'smooth' })"
                    class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-3 z-10
                        w-8 h-8 rounded-full {{ $theme === 'ocean' ? 'glass-water-subtle text-white/70' : 'bg-white border border-gray-200 text-gray-500' }} shadow-md
                        flex items-center justify-center
                        hover:text-primary-600 hover:border-primary-300 hover:shadow-lg
                        transition-all duration-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
        </div>

    </section>
    @endif

    {{-- Featured Products --}}
    @if ($featured->isNotEmpty())
        <section class="{{ $theme === 'ocean' ? '' : 'bg-gray-50 border-t border-gray-200/60' }} py-6">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                {{-- Section Title Pattern --}}
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }}">Featured Products</h2>
                        <div class="w-8 h-0.5 bg-primary-500 rounded-full mt-1"></div>
                    </div>
                    <a href="{{ route('shop') }}"
                    class="text-[11px] font-bold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} hover:text-primary-600
                            uppercase tracking-widest transition-colors flex items-center gap-1">
                        See All
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-4">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    {{-- Flash Sale Section --}}
    @php $flashProducts = \App\Models\Product::with(['images','category'])->activeFlashSale()->where('is_active', true)->take(10)->get(); @endphp
    @if ($flashProducts->isNotEmpty())
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }} flex items-center gap-2">
                    ⚡ Flash Sale
                    <span class="flex items-center gap-1 text-[10px] font-bold text-red-600 bg-red-50
                                border border-red-200 px-2 py-0.5 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-ping"></span> Live
                    </span>
                </h2>
                <div class="w-8 h-0.5 bg-red-500 rounded-full mt-1"></div>
            </div>
            <a href="{{ route('flash-sale') }}"
            class="text-[11px] font-bold text-red-500 hover:text-red-700 uppercase tracking-widest
                    transition-colors flex items-center gap-1">
                See All
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 sm:gap-5">
            @foreach ($flashProducts as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
    @endif

    {{-- Promotional CTA Banner --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="relative overflow-hidden bg-gradient-to-r from-primary-800 to-primary-600 rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-8 shadow-xl">
            {{-- Decorative Background Elements --}}
            <div class="absolute top-0 right-0 -mt-16 -mr-16 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 -mb-16 -ml-16 w-48 h-48 bg-black opacity-10 rounded-full blur-2xl pointer-events-none"></div>

            <div class="text-white text-center md:text-left relative z-10 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/15 rounded-full
                            text-[10px] font-bold tracking-widest uppercase mb-4 text-white border border-white/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    Limited Time Offer
                </span>
                <h3 class="text-2xl sm:text-3xl lg:text-4xl font-bold mb-3 tracking-tight leading-tight">
                    Get 20% off your first order
                </h3>
                <p class="text-primary-100 text-sm mb-0 font-normal">
                    Use code
                    <span class="font-bold text-white bg-white/20 px-2.5 py-1 rounded-lg mx-1
                                border border-white/25 text-xs tracking-widest">WELCOME20</span>
                    at checkout
                </p>
            </div>

            <a href="{{ route('shop') }}"
               class="shrink-0 bg-white text-primary-700 font-extrabold px-8 py-4 rounded-full hover:bg-gray-50 transition duration-300 shadow-lg hover:shadow-xl text-base relative z-10">
                Shop the Sale
            </a>
        </div>
    </section>

    {{-- New Arrivals --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
        {{-- Section Title Pattern --}}
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-base sm:text-lg font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }}">New Arrivals</h2>
                <div class="w-8 h-0.5 bg-primary-500 rounded-full mt-1"></div>
            </div>
            <a href="{{ route('shop') }}"
            class="text-[11px] font-bold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} hover:text-primary-600
                    uppercase tracking-widest transition-colors flex items-center gap-1">
                See All
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2 sm:gap-4">
            @foreach ($newest as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>
@endif
</div>

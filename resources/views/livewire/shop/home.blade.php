<div>
    {{-- Hero Banner Slider --}}
    @php
        $activeBanners = $banners->where('is_active', true)->sortBy('sort_order')->values();
        $sliderBanners = $activeBanners->where('banner_type', 'slider')->values();
        $side1 = $activeBanners->where('banner_type', 'side')->values()->get(0);
        $side2 = $activeBanners->where('banner_type', 'side')->values()->get(1);
    @endphp

    <section class="w-full bg-white py-3">
        <div class="max-w-[1440px] mx-auto px-3">

            <div class="flex flex-col lg:grid lg:grid-cols-4 lg:h-[460px] gap-3">

                {{-- ===== SLIDER ===== --}}
                <div class="lg:col-span-3 relative rounded-2xl overflow-hidden bg-gray-800 group lg:h-full"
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
                <div class="lg:col-span-1 grid grid-cols-2 lg:grid-cols-1 gap-3 lg:h-full">

                    @foreach([$side1, $side2] as $sideBanner)
                        <div class="relative rounded-2xl overflow-hidden bg-gray-100 group lg:h-full">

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
    <section class="bg-white border-b border-gray-100">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 text-center divide-x-0 lg:divide-x divide-gray-100">
                @foreach ([
                    ['icon' => '🚚', 'title' => 'Free Delivery', 'sub' => 'On orders over ৳999'],
                    ['icon' => '🔄', 'title' => 'Easy Returns',  'sub' => '7-day return policy'],
                    ['icon' => '🔒', 'title' => 'Secure Payment','sub' => '100% safe checkout'],
                    ['icon' => '💬', 'title' => '24/7 Support',  'sub' => 'Always here to help'],
                ] as $badge)
                    <div class="flex flex-col items-center gap-2 px-4">
                        <div class="w-12 h-12 bg-primary-50 rounded-full flex items-center justify-center mb-1">
                            <span class="text-2xl">{{ $badge['icon'] }}</span>
                        </div>
                        <p class="text-base font-bold text-gray-900">{{ $badge['title'] }}</p>
                        <p class="text-sm text-gray-500">{{ $badge['sub'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Categories Section --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="flex items-end justify-between mb-8">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Shop by Category</h2>
                    <p class="text-sm sm:text-base text-gray-500 mt-2">Find exactly what you need quickly</p>
                </div>
                <a href="{{ route('shop') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-800 transition flex items-center gap-1">
                    View all <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-5">
                @foreach ($categories as $cat)
                    <a href="{{ route('category', $cat->slug) }}"
                       class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md p-6 text-center hover:border-primary-200 transition-all duration-300">
                        <div class="w-16 h-16 bg-primary-50 group-hover:bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4 transition duration-300">
                            <span class="text-3xl">🏷️</span>
                        </div>
                        <p class="text-base font-bold text-gray-800 group-hover:text-primary-600 transition truncate">{{ $cat->name }}</p>
                        <p class="text-sm text-gray-400 mt-1">{{ $cat->products_count + $cat->children->sum('products_count') }} items</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured Products --}}
    @if ($featured->isNotEmpty())
        <section class="bg-gray-50 py-16 border-t border-gray-200/60">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between mb-8">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Featured Products</h2>
                        <p class="text-sm sm:text-base text-gray-500 mt-2">Hand-picked premium selections just for you</p>
                    </div>
                    <a href="{{ route('shop') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-800 transition flex items-center gap-1">
                        See all <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 sm:gap-6">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Promotional CTA Banner --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="relative overflow-hidden bg-gradient-to-r from-primary-800 to-primary-600 rounded-3xl p-8 sm:p-12 lg:p-16 flex flex-col md:flex-row items-center justify-between gap-8 shadow-xl">
            {{-- Decorative Background Elements --}}
            <div class="absolute top-0 right-0 -mt-16 -mr-16 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 -mb-16 -ml-16 w-48 h-48 bg-black opacity-10 rounded-full blur-2xl pointer-events-none"></div>

            <div class="text-white text-center md:text-left relative z-10 max-w-2xl">
                <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-bold tracking-wider uppercase mb-4 text-primary-50 backdrop-blur-sm">
                    Limited Time Offer
                </span>
                <h3 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold mb-4 tracking-tight leading-tight">
                    Get 20% off your first medical supply order
                </h3>
                <p class="text-primary-100 text-base sm:text-lg mb-0 font-medium">
                    Use code <span class="font-bold text-white bg-white/20 px-2.5 py-1 rounded-lg mx-1 shadow-sm border border-white/30">WELCOME20</span> at checkout to claim your discount.
                </p>
            </div>

            <a href="{{ route('shop') }}"
               class="shrink-0 bg-white text-primary-700 font-extrabold px-8 py-4 rounded-full hover:bg-gray-50 transition duration-300 shadow-lg hover:shadow-xl text-base relative z-10">
                Shop the Sale
            </a>
        </div>
    </section>

    {{-- New Arrivals --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pb-20">
        <div class="flex items-end justify-between mb-8">
            <div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">New Arrivals</h2>
                <p class="text-sm sm:text-base text-gray-500 mt-2">The latest additions to our store</p>
            </div>
            <a href="{{ route('shop') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-800 transition flex items-center gap-1">
                See all <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 sm:gap-6">
            @foreach ($newest as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>

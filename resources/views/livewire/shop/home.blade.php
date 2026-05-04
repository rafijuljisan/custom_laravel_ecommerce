<div>
    {{-- Hero Banner Slider --}}
    <section x-data="{ current: 0, total: {{ max($banners->count(), 1) }} }"
             x-init="setInterval(() => current = (current + 1) % total, 5000)"
             class="relative overflow-hidden bg-gray-900 group"
             style="min-height: 440px;">

        @forelse ($banners as $i => $banner)
            <div x-show="current === {{ $i }}"
                 x-transition:enter="transition-opacity duration-700 ease-in-out"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity duration-700 ease-in-out"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute inset-0">

                @if ($banner->getFirstMediaUrl('banners'))
                    <img src="{{ $banner->getFirstMediaUrl('banners', 'banner') }}"
                         class="w-full h-full object-cover opacity-70" alt="{{ $banner->title }}">
                @endif

                @if ($banner->title)
                    <div class="absolute inset-0 flex items-center justify-center bg-black/20">
                        <div class="text-center text-white px-4 max-w-4xl mx-auto transform transition-transform duration-700 translate-y-0">
                            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold mb-5 tracking-tight drop-shadow-lg leading-tight">
                                {{ $banner->title }}
                            </h1>
                            @if ($banner->link_url)
                                <a href="{{ $banner->link_url }}"
                                   class="inline-block bg-primary-600 hover:bg-primary-700 text-white font-semibold px-8 py-3.5 rounded-full transition duration-300 shadow-lg hover:shadow-xl text-base sm:text-lg">
                                    Shop Now
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @empty
            {{-- Default hero when no banners --}}
            <div class="flex items-center justify-center min-h-[440px] bg-gradient-to-br from-primary-800 to-gray-900 relative">
                <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10"></div>
                <div class="text-center text-white px-6 relative z-10 max-w-3xl">
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold mb-5 tracking-tight leading-tight">
                        Welcome to ShopBD
                    </h1>
                    <p class="text-lg sm:text-xl text-primary-100 mb-8 font-medium">
                        Discover premium daily care, medical supplies, and general products at the best prices.
                    </p>
                    <a href="{{ route('shop') }}"
                       class="inline-block bg-white text-primary-700 font-bold px-8 py-3.5 rounded-full hover:bg-gray-100 transition duration-300 shadow-lg text-base">
                        Explore Products
                    </a>
                </div>
            </div>
        @endforelse

        {{-- Slider Navigation Dots --}}
        @if ($banners->count() > 1)
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2.5 z-20">
                @foreach ($banners as $i => $b)
                    <button @click="current = {{ $i }}"
                            class="rounded-full transition-all duration-300"
                            :class="current === {{ $i }} ? 'w-8 h-2.5 bg-primary-500' : 'w-2.5 h-2.5 bg-white/50 hover:bg-white/80'"></button>
                @endforeach
            </div>
        @endif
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
                        <p class="text-sm text-gray-400 mt-1">{{ $cat->products_count }} items</p>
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

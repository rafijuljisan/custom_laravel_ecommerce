<div>
    {{-- Hero Banner Slider --}}
    <section x-data="{ current: 0, total: {{ max($banners->count(), 1) }} }"
             x-init="setInterval(() => current = (current + 1) % total, 4000)"
             class="relative overflow-hidden bg-gray-900"
             style="min-height: 380px;">

        @forelse ($banners as $i => $banner)
            <div x-show="current === {{ $i }}" x-transition.opacity class="absolute inset-0">
                @if ($banner->getFirstMediaUrl('banners'))
                    <img src="{{ $banner->getFirstMediaUrl('banners', 'banner') }}"
                         class="w-full h-full object-cover opacity-80" alt="{{ $banner->title }}">
                @endif
                @if ($banner->title)
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="text-center text-white px-4">
                            <h1 class="text-3xl sm:text-5xl font-bold mb-4 drop-shadow-lg">{{ $banner->title }}</h1>
                            @if ($banner->link_url)
                                <a href="{{ $banner->link_url }}"
                                   class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-xl transition text-sm sm:text-base">
                                    Shop Now
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @empty
            {{-- Default hero when no banners --}}
            <div class="flex items-center justify-center min-h-96 bg-gradient-to-br from-indigo-600 to-purple-700">
                <div class="text-center text-white px-4">
                    <h1 class="text-3xl sm:text-5xl font-bold mb-4">Welcome to ShopBD</h1>
                    <p class="text-lg text-indigo-200 mb-6">Discover amazing products at great prices</p>
                    <a href="{{ route('shop') }}"
                       class="inline-block bg-white text-indigo-600 font-semibold px-8 py-3 rounded-xl hover:bg-gray-100 transition">
                        Shop Now
                    </a>
                </div>
            </div>
        @endforelse

        {{-- Dots --}}
        @if ($banners->count() > 1)
            <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex gap-2">
                @foreach ($banners as $i => $b)
                    <button @click="current = {{ $i }}"
                            class="w-2 h-2 rounded-full transition"
                            :class="current === {{ $i }} ? 'bg-white' : 'bg-white/40'"></button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Trust Badges --}}
    <section class="bg-white border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                @foreach ([
                    ['icon' => '🚚', 'title' => 'Free Delivery', 'sub' => 'On orders over ৳999'],
                    ['icon' => '🔄', 'title' => 'Easy Returns',  'sub' => '7-day return policy'],
                    ['icon' => '🔒', 'title' => 'Secure Payment','sub' => '100% safe checkout'],
                    ['icon' => '💬', 'title' => '24/7 Support',  'sub' => 'Always here to help'],
                ] as $badge)
                    <div class="flex flex-col items-center gap-1">
                        <span class="text-2xl">{{ $badge['icon'] }}</span>
                        <p class="text-sm font-semibold text-gray-900">{{ $badge['title'] }}</p>
                        <p class="text-xs text-gray-500">{{ $badge['sub'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Shop by Category</h2>
                <a href="{{ route('shop') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">View all →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($categories as $cat)
                    <a href="{{ route('category', $cat->slug) }}"
                       class="group bg-white rounded-2xl border border-gray-100 shadow-sm p-4 text-center hover:border-indigo-200 hover:shadow-md transition-all">
                        <div class="w-12 h-12 bg-indigo-50 group-hover:bg-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3 transition">
                            <span class="text-2xl">🏷️</span>
                        </div>
                        <p class="text-sm font-semibold text-gray-800 group-hover:text-indigo-600 transition truncate">{{ $cat->name }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $cat->products_count }} items</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured Products --}}
    @if ($featured->isNotEmpty())
        <section class="bg-white py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Featured Products</h2>
                        <p class="text-sm text-gray-500 mt-0.5">Hand-picked just for you</p>
                    </div>
                    <a href="{{ route('shop') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">See all →</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                    @foreach ($featured as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Promo Banner --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-3xl p-8 sm:p-12 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="text-white text-center sm:text-left">
                <p class="text-sm font-semibold text-indigo-200 mb-1">Limited Time Offer</p>
                <h3 class="text-2xl sm:text-3xl font-bold mb-2">Get 20% off your first order</h3>
                <p class="text-indigo-200 text-sm">Use code <span class="font-bold text-white bg-white/20 px-2 py-0.5 rounded-lg">WELCOME20</span> at checkout</p>
            </div>
            <a href="{{ route('shop') }}"
               class="flex-shrink-0 bg-white text-indigo-600 font-bold px-8 py-3 rounded-xl hover:bg-gray-100 transition text-sm">
                Shop Now
            </a>
        </div>
    </section>

    {{-- Newest Products --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">New Arrivals</h2>
                <p class="text-sm text-gray-500 mt-0.5">Fresh products just in</p>
            </div>
            <a href="{{ route('shop') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">See all →</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach ($newest as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>

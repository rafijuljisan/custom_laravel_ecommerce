<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            {{ $category ? ucfirst(str_replace('-', ' ', $category)) : 'All Products' }}
        </h1>
        <p class="text-sm text-gray-500 mt-2 font-medium">
            Showing {{ $products->total() }} product{{ $products->total() !== 1 ? 's' : '' }}
        </p>
    </div>

    {{-- ── Cart success flash ────────────────────────────────────────────────── --}}
    @if (session()->has('cart_success'))
        <div class="mb-6 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-bold shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 3000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('cart_success') }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-8">

        {{-- ══ SIDEBAR ═══════════════════════════════════════════════════════════ --}}
        <aside class="lg:w-64 flex-shrink-0" x-data="{ open: false }">

            {{-- Mobile toggle --}}
            <button @click="open = !open"
                    class="lg:hidden w-full flex items-center justify-between bg-white rounded-2xl border border-gray-200 px-5 py-3.5 text-sm font-bold text-gray-800 mb-4 shadow-sm">
                <span class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    Filter Products
                </span>
                <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div class="hidden lg:flex lg:flex-col space-y-5" :class="open ? '!flex !flex-col' : ''">

                {{-- Search --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-extrabold text-gray-900 mb-4 tracking-tight">Search</h3>
                    <div class="relative">
                        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               wire:model.live.debounce.400ms="q"
                               placeholder="Search products…"
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm bg-gray-50/50 hover:bg-white focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow font-medium placeholder-gray-400">
                    </div>
                </div>

                {{-- Categories --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-extrabold text-gray-900 mb-4 tracking-tight">Categories</h3>
                    <ul class="space-y-1">
                        <li>
                            <button wire:click="$set('category', '')"
                                    class="w-full text-left text-sm px-3 py-2 rounded-lg transition-all duration-200
                                           {{ $category === '' ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' }}">
                                All Categories
                            </button>
                        </li>
                        @foreach ($categories as $cat)
                            <li>
                                <button wire:click="$set('category', '{{ $cat->slug }}')"
                                        class="w-full text-left text-sm px-3 py-2 rounded-lg transition-all duration-200 flex items-center justify-between group
                                               {{ $category === $cat->slug ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' }}">
                                    <span class="truncate pr-2">{{ $cat->name }}</span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md transition-colors flex-shrink-0
                                                 {{ $category === $cat->slug ? 'bg-primary-100 text-primary-700' : 'bg-gray-100 text-gray-500 group-hover:bg-gray-200' }}">
                                        {{ $cat->products_count + $cat->children->sum('products_count') }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Price Range --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-extrabold text-gray-900 mb-4 tracking-tight">Price Range</h3>
                    <div class="flex items-center gap-2">
                        <input type="number"
                               wire:model.live.debounce.500ms="min_price"
                               placeholder="Min ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm bg-gray-50/50 hover:bg-white focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow font-medium">
                        <span class="text-gray-300 font-bold flex-shrink-0">–</span>
                        <input type="number"
                               wire:model.live.debounce.500ms="max_price"
                               placeholder="Max ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm bg-gray-50/50 hover:bg-white focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow font-medium">
                    </div>
                </div>

                {{-- In-stock only toggle --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-extrabold text-gray-900 mb-4 tracking-tight">Availability</h3>
                    <button wire:click="$toggle('inStockOnly')"
                            class="w-full flex items-center justify-between text-sm font-bold text-gray-700 group">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $inStockOnly ? 'bg-green-500' : 'bg-gray-300' }} transition-colors"></span>
                            In Stock Only
                        </span>
                        {{-- Toggle switch --}}
                        <span class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $inStockOnly ? 'bg-primary-600' : 'bg-gray-200' }}">
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $inStockOnly ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </span>
                    </button>
                </div>

                {{-- Active filter summary + clear --}}
                @if ($q || $category || $min_price || $max_price || $inStockOnly)
                    <button wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false)"
                            class="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl text-xs font-bold text-red-600 border border-red-200 bg-red-50 hover:bg-red-100 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Clear All Filters
                    </button>
                @endif

            </div>
        </aside>

        {{-- ══ PRODUCT GRID AREA ══════════════════════════════════════════════════ --}}
        <div class="flex-1 min-w-0">

            {{-- ── Sort & results bar ───────────────────────────────────────── --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between bg-white rounded-2xl border border-gray-100 shadow-sm px-5 py-4 mb-6 gap-4">

                <div class="flex items-center gap-3 flex-wrap">
                    <p class="text-sm text-gray-500 font-medium hidden sm:block">
                        Showing
                        <span class="font-bold text-gray-900">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</span>
                        of
                        <span class="font-bold text-gray-900">{{ $products->total() }}</span>
                    </p>

                    {{-- Active filter pills --}}
                    @if ($q)
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-primary-50 text-primary-700 border border-primary-200 px-3 py-1 rounded-full">
                            "{{ $q }}"
                            <button wire:click="$set('q', '')" class="hover:text-primary-900 transition">×</button>
                        </span>
                    @endif
                    @if ($category)
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-primary-50 text-primary-700 border border-primary-200 px-3 py-1 rounded-full">
                            {{ ucfirst(str_replace('-', ' ', $category)) }}
                            <button wire:click="$set('category', '')" class="hover:text-primary-900 transition">×</button>
                        </span>
                    @endif
                    @if ($inStockOnly)
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-green-50 text-green-700 border border-green-200 px-3 py-1 rounded-full">
                            In Stock Only
                            <button wire:click="$set('inStockOnly', false)" class="hover:text-green-900 transition">×</button>
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-3 w-full sm:w-auto">
                    <span class="text-sm font-bold text-gray-700 sm:hidden">Sort by:</span>
                    <select wire:model.live="sort"
                            class="text-sm font-medium border border-gray-200 rounded-xl px-4 py-2.5 bg-gray-50/50 hover:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow cursor-pointer min-w-[170px]">
                        <option value="latest">Latest Arrivals</option>
                        <option value="featured">Featured First</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                        <option value="top_rated">Top Rated</option>
                    </select>
                </div>
            </div>

            {{-- ── Loading overlay ──────────────────────────────────────────── --}}
            <div wire:loading.flex wire:target="q, category, sort, min_price, max_price, inStockOnly"
                 class="items-center justify-center gap-3 text-sm font-bold text-primary-600 mb-4">
                <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                Updating results…
            </div>

            {{-- ── Product Grid ─────────────────────────────────────────────── --}}
            @if ($products->isNotEmpty())
                {{-- SKELETONS: visible while loading --}}
                <div wire:loading
                    wire:target="q, category, sort, min_price, max_price, inStockOnly"
                    class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @for ($i = 0; $i < 8; $i++)
                        @include('livewire.shop.partials.product-card-skeleton')
                    @endfor
                </div>

                {{-- REAL CARDS: hidden while loading --}}
                <div wire:loading.remove
                    wire:target="q, category, sort, min_price, max_price, inStockOnly"
                    class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @foreach ($products as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-10">
                    {{ $products->links() }}
                </div>

            @else
                {{-- ── Empty state ──────────────────────────────────────────── --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 sm:p-20 text-center flex flex-col items-center justify-center min-h-[40vh]">
                    <div class="w-24 h-24 bg-primary-50 rounded-full flex items-center justify-center mb-6">
                        <svg class="w-12 h-12 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-extrabold text-gray-800 mb-2 tracking-tight">No products found</h3>
                    <p class="text-gray-500 mb-8 font-medium max-w-sm leading-relaxed">
                        We couldn't find anything matching your filters. Try broadening your search or clearing a filter.
                    </p>
                    <button wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false)"
                            class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold px-8 py-3.5 rounded-full shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Clear All Filters
                    </button>
                </div>
            @endif
        </div>

    </div>
</div>

<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 pb-8 sm:pb-12">

    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="flex items-end justify-between gap-4 mb-3 sm:mb-4 border-b border-gray-100 pb-2">
        <h1 class="text-lg sm:text-xl font-bold text-gray-800 tracking-tight">
            {{ $category ? ucfirst(str_replace('-', ' ', $category)) : 'All Products' }}
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 font-medium whitespace-nowrap">
            Showing {{ $products->total() }} product{{ $products->total() !== 1 ? 's' : '' }}
        </p>
    </div>

    {{-- ── Cart success flash ────────────────────────────────────────────────── --}}
    @if (session()->has('cart_success'))
        <div class="mb-6 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-bold shadow-sm"
            x-data x-init="setTimeout(() => $el.remove(), 3000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd" />
            </svg>
            {{ session('cart_success') }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-0 lg:gap-8" x-data="{ filterOpen: false }">

        {{-- ══ SIDEBAR ═══════════════════════════════════════════════════════════ --}}
        <aside class="lg:w-[280px] flex-shrink-0">

            {{-- Mobile Backdrop --}}
            <div x-show="filterOpen"
                 style="display: none;"
                 x-transition.opacity.duration.300ms
                 @click="filterOpen = false"
                 class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 lg:hidden">
            </div>

            {{-- Filter Panel (Single Card Style) --}}
            <div class="fixed inset-y-0 left-0 z-50 w-[85%] max-w-[320px] bg-white h-full overflow-y-auto transform transition-transform duration-300 ease-in-out lg:static lg:w-full lg:h-auto lg:overflow-visible lg:translate-x-0 lg:rounded-2xl lg:border lg:border-gray-100 lg:shadow-sm"
                 :class="filterOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:shadow-none'">

                <div class="p-5">

                    {{-- 1. Header (Filter & Clear All) --}}
                    <div class="flex items-center justify-between pb-5 border-b border-gray-100 mb-6">
                        <span class="text-xs font-extrabold text-primary-700 tracking-widest uppercase">Filter</span>

                        <div class="flex items-center gap-3">
                            @if ($q || $category || $min_price || $max_price || $inStockOnly)
                                <button @click="filterOpen = false" wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false)"
                                        class="text-[10px] font-bold text-gray-500 hover:text-gray-900 tracking-wider uppercase transition-colors">
                                    Clear All
                                </button>
                            @endif

                            {{-- Mobile Close Button --}}
                            <button @click="filterOpen = false" class="lg:hidden text-gray-400 hover:text-red-500">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 2. Search Name --}}
                    <div class="pb-6 border-b border-gray-100 mb-6">
                        <h3 class="flex items-center gap-2.5 mb-3.5 text-[11px] font-bold uppercase tracking-widest text-gray-800">
                            <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Search Name
                        </h3>
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.400ms="q" placeholder="e.g. Product name..."
                                   class="w-full rounded-lg border border-gray-200 pl-3 pr-10 py-2.5 text-sm bg-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 transition-colors shadow-sm placeholder-gray-400">
                            <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                    </div>

                    {{-- 3. Category (Converted to Select to save space) --}}
                    <div class="pb-6 border-b border-gray-100 mb-6">
                        <h3 class="flex items-center gap-2.5 mb-3.5 text-[11px] font-bold uppercase tracking-widest text-gray-800">
                            <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            Category
                        </h3>
                        <select wire:model.live="category" class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm bg-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 shadow-sm cursor-pointer text-gray-700">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->products_count + $cat->children->sum('products_count') }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 4. Price Range --}}
                    <div class="pb-6 border-b border-gray-100 mb-6">
                        <h3 class="flex items-center gap-2.5 mb-3.5 text-[11px] font-bold uppercase tracking-widest text-gray-800">
                            <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Price Range (৳)
                        </h3>
                        <div class="flex items-center gap-3">
                            <input type="number" wire:model.live.debounce.500ms="min_price" placeholder="Min" class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm bg-white text-center shadow-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500 placeholder-gray-400">
                            <span class="text-gray-400 font-medium">-</span>
                            <input type="number" wire:model.live.debounce.500ms="max_price" placeholder="Max" class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm bg-white text-center shadow-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500 placeholder-gray-400">
                        </div>
                    </div>

                    {{-- 5. Availability --}}
                    <div>
                        <h3 class="flex items-center gap-2.5 mb-3.5 text-[11px] font-bold uppercase tracking-widest text-gray-800">
                            <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Availability
                        </h3>
                        <button wire:click="$toggle('inStockOnly')" class="w-full rounded-lg border border-gray-200 px-4 py-2.5 bg-white shadow-sm flex items-center justify-between text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                            <span>In Stock Only</span>
                            <span class="relative inline-flex h-5 w-9 rounded-full border-2 border-transparent transition-colors {{ $inStockOnly ? 'bg-primary-600' : 'bg-gray-200' }}">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $inStockOnly ? 'translate-x-4' : 'translate-x-0' }}"></span>
                            </span>
                        </button>
                    </div>

                </div>
            </div>
        </aside>

        {{-- ══ PRODUCT GRID AREA ══════════════════════════════════════════════════ --}}
        <div class="flex-1 min-w-0">

            {{-- ── Sort & results bar ───────────────────────────────────────── --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between bg-white rounded-xl border border-gray-100 shadow-sm px-4 sm:px-5 py-3 sm:py-4 mb-4 gap-4">

                {{-- Mobile: Filters & Sort in one line --}}
                <div class="flex items-center justify-between gap-3 w-full sm:w-auto sm:order-2">

                    {{-- Mobile Filter Button (Moved here) --}}
                    <button @click="filterOpen = true"
                            class="lg:hidden flex-shrink-0 flex items-center justify-center gap-1.5 border border-primary-500 text-primary-600 bg-white px-3 py-2 rounded-md text-xs font-bold uppercase tracking-wider transition-colors hover:bg-primary-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                        </svg>
                        Filters
                    </button>

                    {{-- Sort Dropdown --}}
                    <select wire:model.live="sort"
                            class="w-full sm:w-auto flex-1 sm:flex-none text-sm font-medium border border-gray-200 rounded-md px-3 py-2 bg-white hover:bg-gray-50 focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 transition-shadow cursor-pointer">
                        <option value="latest">Latest Arrivals</option>
                        <option value="featured">Featured First</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                        <option value="top_rated">Top Rated</option>
                    </select>
                </div>

                {{-- Showing Results & Active Filter Pills --}}
                <div class="flex items-center gap-3 flex-wrap sm:order-1">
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
            </div>

            {{-- ── Loading overlay ──────────────────────────────────────────── --}}
            <div wire:loading.flex wire:target="q, category, sort, min_price, max_price, inStockOnly"
                class="items-center justify-center gap-3 text-sm font-bold text-primary-600 mb-4">
                <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                        stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Updating results…
            </div>

            {{-- ── Product Grid ─────────────────────────────────────────────── --}}
            @if ($products->isNotEmpty())
                {{-- SKELETONS: visible while loading --}}
                <div wire:loading wire:target="q, category, sort, min_price, max_price, inStockOnly"
                    class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @for ($i = 0; $i < 8; $i++)
                        @include('livewire.shop.partials.product-card-skeleton')
                    @endfor
                </div>

                {{-- REAL CARDS: hidden while loading --}}
                <div wire:loading.remove wire:target="q, category, sort, min_price, max_price, inStockOnly"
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
                <div
                    class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 sm:p-20 text-center flex flex-col items-center justify-center min-h-[40vh]">
                    <div class="w-24 h-24 bg-primary-50 rounded-full flex items-center justify-center mb-6">
                        <svg class="w-12 h-12 text-primary-300" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-extrabold text-gray-800 mb-2 tracking-tight">No products found</h3>
                    <p class="text-gray-500 mb-8 font-medium max-w-sm leading-relaxed">
                        We couldn't find anything matching your filters. Try broadening your search or clearing a
                        filter.
                    </p>
                    <button
                        wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false)"
                        class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold px-8 py-3.5 rounded-full shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Clear All Filters
                    </button>
                </div>
            @endif
        </div>

    </div>
</div>

<div>
@if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    @include('livewire.shop.themes.caravan.product-list')
@elseif (\App\Models\Setting::get('store_theme', 'indigo') === 'glass')
    @include('livewire.shop.themes.glass.product-list')
@else
@php
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
@endphp
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 pb-8 sm:pb-12">

    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="flex items-end justify-between gap-4 mb-3 sm:mb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} pb-2">
        <h1 class="text-lg sm:text-xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-800' }} tracking-tight">
            {{ $category ? ucfirst(str_replace('-', ' ', $category)) : 'All Products' }}
        </h1>
        <p class="text-xs sm:text-sm {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }} font-medium whitespace-nowrap">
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
            <div class="fixed inset-y-0 left-0 z-50 w-[85%] max-w-[320px] {{ $theme === 'ocean' ? 'glass-water' : 'bg-white' }} h-full overflow-y-auto transform transition-transform duration-300 ease-in-out lg:static lg:w-full lg:h-auto lg:overflow-visible lg:translate-x-0 lg:rounded-2xl {{ $theme === 'ocean' ? '' : 'lg:border lg:border-gray-100' }} lg:shadow-sm"
                 :class="filterOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:shadow-none'">

            <div class="p-4">

                {{-- Header --}}
                <div class="flex items-center justify-between pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4">
                    <span class="text-xs font-extrabold text-primary-700 tracking-widest uppercase">Filter</span>
                    <div class="flex items-center gap-3">
                        @if ($q || $category || $min_price || $max_price || $inStockOnly || $featuredOnly || $flashOnly || $onSaleOnly || $minRating || !empty($selectedTags))
                            <button @click="filterOpen = false"
                                    wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false); $set('featuredOnly', false); $set('flashOnly', false); $set('onSaleOnly', false); $set('minRating',''); $set('selectedTags', [])"
                                    class="text-[10px] font-bold {{ $theme === 'ocean' ? 'text-white/60 hover:text-white' : 'text-gray-500 hover:text-gray-900' }} tracking-wider uppercase transition-colors">
                                Clear All
                            </button>
                        @endif
                        <button @click="filterOpen = false" class="lg:hidden {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} hover:text-red-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Search --}}
                <div class="pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4">
                    <h3 class="flex items-center gap-2 mb-2.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        Search
                    </h3>
                    <div class="relative">
                        <input type="text" wire:model.live.debounce.400ms="q" placeholder="Product name..."
                            class="w-full rounded-lg border border-gray-200 pl-3 pr-9 py-2 text-sm bg-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 transition-colors shadow-sm placeholder-gray-400">
                        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                {{-- Category --}}
                <div class="pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4">
                    <h3 class="flex items-center gap-2 mb-2.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        Category
                    </h3>
                    <select wire:model.live="category"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm bg-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 shadow-sm cursor-pointer text-gray-700">
                        <option value="">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->products_count + $cat->children->sum('products_count') }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Price Range --}}
                <div class="pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4">
                    <h3 class="flex items-center gap-2 mb-2.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Price Range (৳)
                    </h3>
                    <div class="flex items-center gap-2">
                        <input type="number" wire:model.live.debounce.500ms="min_price" placeholder="Min"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm bg-white text-center shadow-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500 placeholder-gray-400">
                        <span class="{{ $theme === 'ocean' ? 'text-white/40' : 'text-gray-300' }} font-medium">—</span>
                        <input type="number" wire:model.live.debounce.500ms="max_price" placeholder="Max"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm bg-white text-center shadow-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500 placeholder-gray-400">
                    </div>
                </div>

                {{-- Min Rating --}}
                <div class="pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4">
                    <h3 class="flex items-center gap-2 mb-2.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        Min Rating
                    </h3>
                    <div class="flex gap-1.5">
                        @foreach ([1,2,3,4,5] as $star)
                            <button wire:click="$set('minRating', {{ $minRating == $star ? "''" : $star }})"
                                    class="flex-1 py-1.5 rounded-lg border text-xs font-bold transition-all
                                        {{ $minRating == $star
                                            ? 'bg-amber-400 border-amber-400 text-white'
                                            : ($theme === 'ocean' ? 'border-white/25 text-white/70 hover:border-amber-300' : 'border-gray-200 text-gray-500 hover:border-amber-300') }}">
                                {{ $star }}★
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Toggles: In Stock / Featured / Flash Sale --}}
                <div class="pb-4 {{ $theme === 'ocean' ? 'border-b border-white/15' : 'border-b border-gray-100' }} mb-4 flex flex-col gap-2">
                    <h3 class="flex items-center gap-2 mb-0.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        Quick Filters
                    </h3>

                    {{-- In Stock --}}
                    <button wire:click="$toggle('inStockOnly')"
                            class="w-full rounded-lg border {{ $theme === 'ocean' ? 'border-white/20 bg-white/5 text-white/80 hover:bg-white/10' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }} px-3 py-2 shadow-sm flex items-center justify-between text-xs font-semibold transition-colors">
                        <span class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full {{ $inStockOnly ? 'bg-green-500' : 'bg-gray-300' }}"></span>
                            In Stock Only
                        </span>
                        <span class="relative inline-flex h-4 w-8 rounded-full border-2 border-transparent transition-colors {{ $inStockOnly ? 'bg-primary-600' : 'bg-gray-200' }}">
                            <span class="inline-block h-3 w-3 transform rounded-full bg-white shadow transition-transform {{ $inStockOnly ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </span>
                    </button>

                    {{-- Featured Only --}}
                    <button wire:click="$toggle('featuredOnly')"
                            class="w-full rounded-lg border {{ $theme === 'ocean' ? 'border-white/20 bg-white/5 text-white/80 hover:bg-white/10' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }} px-3 py-2 shadow-sm flex items-center justify-between text-xs font-semibold transition-colors">
                        <span class="flex items-center gap-2">
                            <span class="text-amber-400 text-[10px]">★</span>
                            Featured Only
                        </span>
                        <span class="relative inline-flex h-4 w-8 rounded-full border-2 border-transparent transition-colors {{ $featuredOnly ? 'bg-primary-600' : 'bg-gray-200' }}">
                            <span class="inline-block h-3 w-3 transform rounded-full bg-white shadow transition-transform {{ $featuredOnly ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </span>
                    </button>

                    {{-- Flash Sale Only --}}
                    <button wire:click="$toggle('flashOnly')"
                            class="w-full rounded-lg border {{ $theme === 'ocean' ? 'border-white/20 bg-white/5 text-white/80 hover:bg-white/10' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }} px-3 py-2 shadow-sm flex items-center justify-between text-xs font-semibold transition-colors">
                        <span class="flex items-center gap-2">
                            <span class="text-red-500 text-[10px]">⚡</span>
                            Flash Sale Only
                        </span>
                        <span class="relative inline-flex h-4 w-8 rounded-full border-2 border-transparent transition-colors {{ $flashOnly ? 'bg-red-500' : 'bg-gray-200' }}">
                            <span class="inline-block h-3 w-3 transform rounded-full bg-white shadow transition-transform {{ $flashOnly ? 'translate-x-4' : 'translate-x-0' }}"></span>
                        </span>
                    </button>
                </div>

                {{-- Tags --}}
                <div>
                    <h3 class="flex items-center gap-2 mb-2.5 text-[11px] font-bold uppercase tracking-widest {{ $theme === 'ocean' ? 'text-white/80' : 'text-gray-800' }}">
                        <svg class="w-3.5 h-3.5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
                        Tags
                    </h3>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($allTags as $tag)
                            <button wire:click="toggleTag('{{ $tag->name }}')"
                                    class="text-[11px] font-semibold px-2.5 py-1 rounded-full border transition-all
                                        {{ in_array($tag->name, $selectedTags)
                                            ? 'bg-primary-600 border-primary-600 text-white'
                                            : ($theme === 'ocean' ? 'border-white/20 text-white/60 hover:border-primary-300 hover:text-primary-400' : 'border-gray-200 text-gray-500 hover:border-primary-300 hover:text-primary-600') }}">
                                #{{ $tag->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

            </div>
            </div>
        </aside>

        {{-- ══ PRODUCT GRID AREA ══════════════════════════════════════════════════ --}}
        <div class="flex-1 min-w-0">

            {{-- ── Sort & results bar ───────────────────────────────────────── --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-white border border-gray-100' }} rounded-xl shadow-sm px-4 sm:px-5 py-3 sm:py-4 mb-4 gap-4">

                {{-- Mobile: Filters & Sort in one line --}}
                <div class="flex items-center justify-between gap-3 w-full sm:w-auto sm:order-2">

                    {{-- Mobile Filter Button (Moved here) --}}
                    <button @click="filterOpen = true"
                            class="lg:hidden flex-shrink-0 flex items-center justify-center gap-1.5 border border-primary-500 text-primary-500 {{ $theme === 'ocean' ? 'bg-white/10 hover:bg-white/20' : 'bg-white hover:bg-primary-50 text-primary-600' }} px-3 py-2 rounded-md text-xs font-bold uppercase tracking-wider transition-colors">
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
                    <select wire:model.live="perPage"
                            class="w-full sm:w-auto text-sm font-medium border border-gray-200 rounded-md px-3 py-2 bg-white hover:bg-gray-50 focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 transition-shadow cursor-pointer">
                        <option value="12">12 / page</option>
                        <option value="24">24 / page</option>
                        <option value="48">48 / page</option>
                        <option value="96">96 / page</option>
                    </select>
                </div>

                {{-- Showing Results & Active Filter Pills --}}
                <div class="flex items-center gap-3 flex-wrap sm:order-1">
                    <p class="text-sm {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }} font-medium hidden sm:block">
                        Showing
                        <span class="font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</span>
                        of
                        <span class="font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $products->total() }}</span>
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
            <div wire:loading.flex wire:target="q, category, sort, min_price, max_price, inStockOnly, perPage, featuredOnly, flashOnly, onSaleOnly, minRating, selectedTags"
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
                <div wire:loading wire:target="q, category, sort, min_price, max_price, inStockOnly, perPage, featuredOnly, flashOnly, onSaleOnly, minRating, selectedTags"
                    class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @for ($i = 0; $i < 8; $i++)
                        @include('livewire.shop.partials.product-card-skeleton')
                    @endfor
                </div>

                {{-- REAL CARDS: hidden while loading --}}
                <div wire:loading.remove wire:target="q, category, sort, min_price, max_price, inStockOnly, perPage, featuredOnly, flashOnly, onSaleOnly, minRating, selectedTags"
                    class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @foreach ($products as $product)
                        <div wire:key="prod-{{ $product->id }}" class="contents">
                            @include('livewire.shop.partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @else
                {{-- ── Empty state ──────────────────────────────────────────── --}}
                <div
                    class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-3xl shadow-sm p-12 sm:p-20 text-center flex flex-col items-center justify-center min-h-[40vh]">
                    <div class="w-24 h-24 bg-primary-50 rounded-full flex items-center justify-center mb-6">
                        <svg class="w-12 h-12 text-primary-300" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-extrabold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-800' }} mb-2 tracking-tight">No products found</h3>
                    <p class="{{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }} mb-8 font-medium max-w-sm leading-relaxed">
                        We couldn't find anything matching your filters. Try broadening your search or clearing a
                        filter.
                    </p>
                    <button
                        wire:click="$set('q',''); $set('category',''); $set('min_price',''); $set('max_price',''); $set('inStockOnly', false); $set('featuredOnly', false); $set('flashOnly', false); $set('onSaleOnly', false); $set('minRating',''); $set('selectedTags', [])"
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
@endif
</div>

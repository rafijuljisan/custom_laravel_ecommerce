<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            {{ $category ? ucfirst(str_replace('-', ' ', $category)) : 'All Products' }}
        </h1>
        <p class="text-sm text-gray-500 mt-2 font-medium">Showing {{ $products->total() }} product(s)</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">

        {{-- Sidebar Filters --}}
        <aside class="lg:w-64 flex-shrink-0" x-data="{ open: false }">

            {{-- Mobile filter toggle --}}
            <button @click="open = !open"
                    class="lg:hidden w-full flex items-center justify-between bg-white rounded-2xl border border-gray-200 px-5 py-3.5 text-sm font-bold text-gray-800 mb-4 shadow-sm">
                <span class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    Filter Products
                </span>
                <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div class="hidden lg:flex lg:flex-col space-y-6" :class="open ? '!flex !flex-col' : ''">

                {{-- Search --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 sm:p-6">
                    <h3 class="text-base font-extrabold text-gray-900 mb-4 tracking-tight">Search</h3>
                    <div class="relative">
                        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" wire:model.live.debounce.400ms="q"
                               placeholder="Search products..."
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white font-medium placeholder-gray-400">
                    </div>
                </div>

                {{-- Categories --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 sm:p-6">
                    <h3 class="text-base font-extrabold text-gray-900 mb-4 tracking-tight">Categories</h3>
                    <ul class="space-y-2">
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
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md transition-colors
                                                {{ $category === $cat->slug ? 'bg-primary-100 text-primary-700' : 'bg-gray-100 text-gray-500 group-hover:bg-gray-200' }}">
                                        {{ $cat->products_count }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Price Range --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 sm:p-6">
                    <h3 class="text-base font-extrabold text-gray-900 mb-4 tracking-tight">Price Range</h3>
                    <div class="flex items-center gap-3">
                        <input type="number" wire:model.live.debounce.500ms="min_price"
                               placeholder="Min ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white font-medium">
                        <span class="text-gray-300 font-bold">-</span>
                        <input type="number" wire:model.live.debounce.500ms="max_price"
                               placeholder="Max ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white font-medium">
                    </div>
                </div>

            </div>
        </aside>

        {{-- Products Grid Area --}}
        <div class="flex-1 min-w-0">

            {{-- Sort Bar --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between bg-white rounded-2xl border border-gray-100 shadow-sm px-5 py-4 mb-6 gap-4">
                <p class="text-sm text-gray-500 font-medium hidden sm:block">
                    Showing <span class="font-bold text-gray-900">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</span>
                    of <span class="font-bold text-gray-900">{{ $products->total() }}</span> results
                </p>
                <div class="flex items-center justify-between sm:justify-end gap-3 w-full sm:w-auto">
                    <span class="text-sm font-bold text-gray-700 sm:hidden">Sort by:</span>
                    <select wire:model.live="sort"
                            class="text-sm font-medium border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50/50 hover:bg-white transition-shadow cursor-pointer min-w-[160px]">
                        <option value="latest">Latest Arrivals</option>
                        <option value="featured">Featured First</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                    </select>
                </div>
            </div>

            {{-- Grid --}}
            @if ($products->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                    @foreach ($products as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @else
                {{-- Empty State --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 sm:p-20 text-center flex flex-col items-center justify-center min-h-[40vh]">
                    <div class="w-24 h-24 bg-primary-50 rounded-full flex items-center justify-center mb-6">
                        <svg class="w-12 h-12 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-extrabold text-gray-800 mb-2 tracking-tight">No products found</h3>
                    <p class="text-gray-500 mb-8 font-medium max-w-sm">We couldn't find any products matching your current filters. Try adjusting your search or categories.</p>

                    <button wire:click="$set('q', ''); $set('category', ''); $set('min_price', ''); $set('max_price', '')"
                            class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold px-8 py-3.5 rounded-full shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-0.5">
                        Clear All Filters
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

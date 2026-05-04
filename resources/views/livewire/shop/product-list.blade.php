<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            {{ $category ? ucfirst(str_replace('-', ' ', $category)) : 'All Products' }}
        </h1>
        <p class="text-sm text-gray-500 mt-1">{{ $products->total() }} products found</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">

        {{-- Sidebar Filters --}}
        <aside class="lg:w-64 flex-shrink-0" x-data="{ open: false }">

            {{-- Mobile filter toggle --}}
            <button @click="open = !open"
                    class="lg:hidden w-full flex items-center justify-between bg-white rounded-xl border border-gray-200 px-4 py-3 text-sm font-medium text-gray-700 mb-3">
                <span>Filters</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div class="hidden lg:block space-y-5" :class="open ? '!block' : ''">

                {{-- Search --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Search</h3>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" wire:model.live.debounce.400ms="q"
                               placeholder="Search products..."
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                {{-- Categories --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Categories</h3>
                    <ul class="space-y-1.5">
                        <li>
                            <button wire:click="$set('category', '')"
                                    class="w-full text-left text-sm px-2 py-1.5 rounded-lg transition
                                           {{ $category === '' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                All Categories
                            </button>
                        </li>
                        @foreach ($categories as $cat)
                            <li>
                                <button wire:click="$set('category', '{{ $cat->slug }}')"
                                        class="w-full text-left text-sm px-2 py-1.5 rounded-lg transition flex items-center justify-between
                                               {{ $category === $cat->slug ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                    <span>{{ $cat->name }}</span>
                                    <span class="text-xs text-gray-400">{{ $cat->products_count }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Price Range --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Price Range</h3>
                    <div class="flex gap-2">
                        <input type="number" wire:model.live.debounce.500ms="min_price"
                               placeholder="Min ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <input type="number" wire:model.live.debounce.500ms="max_price"
                               placeholder="Max ৳"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

            </div>
        </aside>

        {{-- Products Grid --}}
        <div class="flex-1 min-w-0">

            {{-- Sort Bar --}}
            <div class="flex items-center justify-between bg-white rounded-2xl border border-gray-100 shadow-sm px-4 py-3 mb-5">
                <p class="text-sm text-gray-500 hidden sm:block">
                    Showing <span class="font-semibold text-gray-900">{{ $products->firstItem() }}–{{ $products->lastItem() }}</span>
                    of <span class="font-semibold text-gray-900">{{ $products->total() }}</span>
                </p>
                <select wire:model.live="sort"
                        class="text-sm border border-gray-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                    <option value="latest">Latest</option>
                    <option value="featured">Featured</option>
                    <option value="price_low">Price: Low to High</option>
                    <option value="price_high">Price: High to Low</option>
                </select>
            </div>

            {{-- Grid --}}
            @if ($products->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($products as $product)
                        @include('livewire.shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-8">
                    {{ $products->links() }}
                </div>
            @else
                <div class="bg-white rounded-2xl border border-gray-100 p-16 text-center">
                    <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                              d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <p class="text-gray-500 font-medium">No products found</p>
                    <button wire:click="$set('q', '')" class="mt-3 text-sm text-indigo-600 hover:underline">Clear search</button>
                </div>
            @endif
        </div>
    </div>
</div>

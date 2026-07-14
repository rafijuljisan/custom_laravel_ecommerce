<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Products</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your catalog, prices, and stock.</p>
        </div>
        <a href="{{ route('admin.products.create') }}"
           class="px-4 py-2 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Product
        </a>
    </div>
    @if (!empty($selectedIds))
    <div class="mb-4 flex items-center gap-3 px-4 py-2.5 bg-primary-50 border border-primary-200 rounded-xl">
        <span class="text-sm font-bold text-primary-700">{{ count($selectedIds) }} selected</span>
        <select wire:model="bulkAction"
                class="text-sm border border-primary-200 rounded-lg px-2 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
            <option value="">Choose action…</option>
            <option value="activate">Activate</option>
            <option value="deactivate">Deactivate</option>
            <option value="draft">Mark as draft</option>
            <option value="feature">Mark featured</option>
            <option value="unfeature">Unmark featured</option>
            <option value="delete">Delete</option>
        </select>
        <button wire:click="applyBulkAction"
                wire:confirm="{{ $bulkAction === 'delete' ? 'Permanently delete selected products?' : false }}"
                class="px-3 py-1.5 bg-primary-600 text-white text-sm font-bold rounded-lg hover:bg-primary-700 transition">
            Apply
        </button>
        <button wire:click="$set('selectedIds', [])" class="ml-auto text-xs text-primary-500 hover:underline">
            Clear
        </button>
    </div>
    @endif

    {{-- ── Toolbar (single row) ──────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center gap-2 mb-5">

        {{-- Search --}}
        <div class="relative flex-1 min-w-48">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
            <input wire:model.live.debounce.300ms="search"
                type="text"
                placeholder="Search products…"
                class="w-full pl-8 pr-8 py-2 text-sm border border-gray-200 rounded-lg
                        focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
            @if ($search)
                <button wire:click="$set('search', '')"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        {{-- Divider --}}
        <div class="h-6 w-px bg-gray-200 hidden sm:block"></div>

        {{-- Category --}}
        <select wire:model.live="categoryFilter"
                class="text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    focus:ring-2 focus:ring-primary-500 focus:outline-none text-gray-600">
            <option value="">All categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </select>

        {{-- Status --}}
        <select wire:model.live="statusFilter"
                class="text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    focus:ring-2 focus:ring-primary-500 focus:outline-none text-gray-600">
            <option value="all">All statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
            <option value="archived">Archived</option>
        </select>

        {{-- Stock --}}
        <select wire:model.live="stockFilter"
                class="text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    focus:ring-2 focus:ring-primary-500 focus:outline-none text-gray-600">
            <option value="all">All stock</option>
            <option value="low">⚠ Low stock</option>
            <option value="out">✕ Out of stock</option>
            <option value="untracked">∞ Not tracked</option>
        </select>

        {{-- Featured --}}
        <select wire:model.live="featuredFilter"
                class="text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    focus:ring-2 focus:ring-primary-500 focus:outline-none text-gray-600">
            <option value="">Featured: any</option>
            <option value="1">Featured only</option>
            <option value="0">Not featured</option>
        </select>

        {{-- Flash sale toggle --}}
        <label class="flex items-center gap-1.5 text-xs text-gray-500 cursor-pointer
                    border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    hover:border-gray-300 transition select-none
                    {{ $flashSaleFilter ? 'border-orange-300 bg-orange-50 text-orange-600' : '' }}">
            <input type="checkbox" wire:model.live="flashSaleFilter" value="1" class="hidden">
            <svg class="w-3 h-3 {{ $flashSaleFilter ? 'text-orange-500' : 'text-gray-300' }}"
                fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
            </svg>
            Flash sale
        </label>

        {{-- Divider --}}
        <div class="h-6 w-px bg-gray-200 hidden sm:block"></div>

        {{-- Sort --}}
        <select wire:model.live="sortBy"
                class="text-xs border border-gray-200 rounded-lg px-2.5 py-2 bg-white
                    focus:ring-2 focus:ring-primary-500 focus:outline-none text-gray-600">
            <option value="latest">Newest</option>
            <option value="oldest">Oldest</option>
            <option value="name_asc">Name A–Z</option>
            <option value="price_asc">Price ↑</option>
            <option value="price_desc">Price ↓</option>
            <option value="stock_asc">Stock ↑</option>
        </select>

        {{-- Active filter badge + clear --}}
        @php
            $activeFilters = collect([$search, $categoryFilter, $featuredFilter, $flashSaleFilter])
                ->filter()->count()
                + ($statusFilter !== 'all' ? 1 : 0)
                + ($stockFilter  !== 'all' ? 1 : 0)
                + ($sortBy       !== 'latest' ? 1 : 0);
        @endphp
        @if ($activeFilters > 0)
            <button wire:click="resetFilters"
                    class="flex items-center gap-1 text-xs font-bold px-2.5 py-2
                        rounded-lg border border-red-200 bg-red-50 text-red-500
                        hover:bg-red-100 transition">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                {{ $activeFilters }} filter{{ $activeFilters > 1 ? 's' : '' }}
            </button>
        @endif

        {{-- Stock alert badges (compact, right-aligned) --}}
        <div class="ml-auto flex items-center gap-1.5">
            @if ($outOfStockCount > 0)
                <button wire:click="$set('stockFilter', 'out')"
                        class="flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5
                            rounded-lg bg-red-50 border border-red-200 text-red-600
                            hover:bg-red-100 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>
                    {{ $outOfStockCount }} out of stock
                </button>
            @endif
            @if ($lowStockCount > 0)
                <button wire:click="$set('stockFilter', 'low')"
                        class="flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5
                            rounded-lg bg-amber-50 border border-amber-200 text-amber-600
                            hover:bg-amber-100 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse inline-block"></span>
                    {{ $lowStockCount }} low stock
                </button>
            @endif
            @if ($untrackedCount > 0)
                <button wire:click="$set('stockFilter', 'untracked')"
                        class="flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5
                            rounded-lg bg-blue-50 border border-blue-200 text-blue-600
                            hover:bg-blue-100 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-400 inline-block"></span>
                    {{ $untrackedCount }} not tracked
                </button>
            @endif
        </div>

    </div>

    {{-- ── Products Table ────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-100">
                        <th class="px-6 py-4 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Price</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50 transition-colors">

                            <td class="px-6 py-4">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $product->id }}"
                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            </td>
                            {{-- Product --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @php
                                        $thumb = $product->images->firstWhere('is_primary', true)
                                               ?? $product->images->first();
                                    @endphp
                                    @if ($thumb)
                                        <img src="{{ $thumb->url }}" alt="{{ $product->name }}"
                                             class="w-10 h-10 rounded-lg object-cover border border-gray-100 flex-shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-100 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $product->name }}</p>
                                        <p class="text-[11px] font-mono text-gray-400 mt-0.5">/{{ $product->slug }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="px-6 py-4 text-sm text-gray-600 font-medium">
                                {{ $product->category->name ?? '—' }}
                            </td>

                            {{-- Price --}}
                            <td class="px-6 py-4">
                                @if ($product->discount_price)
                                    <p class="text-sm font-bold text-primary-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-900">৳{{ number_format($product->base_price, 2) }}</p>
                                @endif
                            </td>

                            {{-- Stock --}}
                            <td class="px-6 py-4">
                                @if (!$product->track_stock)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-blue-50 border border-blue-200 text-blue-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400 inline-block"></span>
                                        Not Tracked
                                    </span>
                                @elseif ($product->stock_quantity <= 0)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>
                                        Out of Stock
                                    </span>
                                @elseif ($product->stock_quantity <= $product->low_stock_threshold)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-amber-50 border border-amber-200 text-amber-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block animate-pulse"></span>
                                        Low — {{ $product->stock_quantity }} left
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>
                                        {{ $product->stock_quantity }} in stock
                                    </span>
                                @endif
                            </td>

                            {{-- Active status --}}
                            <td class="px-6 py-4">
                                @if ($product->is_active)
                                    <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">Active</span>
                                @else
                                    <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">Inactive</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('product.detail', $product->slug) }}" target="_blank"
                                   class="text-sm font-bold text-gray-400 hover:text-gray-900 transition">View</a>
                                <a href="{{ route('admin.products.edit', $product->id) }}"
                                   class="text-sm font-bold text-primary-600 hover:text-primary-800 transition">Edit</a>
                                <button wire:click="delete({{ $product->id }})"
                                        wire:confirm="Delete this product entirely?"
                                        class="text-sm font-bold text-red-500 hover:text-red-700 transition">Delete</button>
                                <button wire:click="duplicate({{ $product->id }})"
                                        class="text-sm font-bold text-gray-400 hover:text-indigo-600 transition">
                                    Duplicate
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center text-gray-500 font-medium">
                                No products found.
                                @if ($stockFilter !== 'all')
                                    <button wire:click="$set('stockFilter','all')" class="text-primary-600 hover:underline ml-1">Clear filter</button>
                                @else
                                    <a href="{{ route('admin.products.create') }}" class="text-primary-600 hover:underline ml-1">Add one now</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
            {{ $products->links() }}
        </div>
    </div>
</div>

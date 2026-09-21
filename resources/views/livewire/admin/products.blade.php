<div class="space-y-5">

    {{-- ============================================================
         Page Header
    ============================================================ --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Products</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage your catalog, prices, and stock</p>
        </div>

        <a href="{{ route('admin.products.create') }}"
           class="px-4 py-2.5 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm flex items-center gap-2 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="hidden sm:inline">Add Product</span>
            <span class="sm:hidden">Add</span>
        </a>
    </div>

    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 5000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- ============================================================
         Stats — clickable filters (scroll strip on mobile, grid on desktop)
    ============================================================ --}}
    @php
        $statCards = [
            ['label' => 'Total',        'value' => $totalCount,      'color' => 'bg-gray-800',    'ring' => 'ring-gray-200',    'active' => $statusFilter === 'all' && $stockFilter === 'all', 'click' => "\$set('statusFilter', 'all'); \$set('stockFilter', 'all')"],
            ['label' => 'Published',    'value' => $publishedCount,  'color' => 'bg-green-500',   'ring' => 'ring-green-200',   'active' => $statusFilter === 'published',                      'click' => "\$set('statusFilter', '" . ($statusFilter === 'published' ? 'all' : 'published') . "'); \$set('stockFilter', 'all')"],
            ['label' => 'Low Stock',    'value' => $lowStockCount,   'color' => 'bg-amber-500',   'ring' => 'ring-amber-200',   'active' => $stockFilter === 'low',                              'click' => "\$set('stockFilter', '" . ($stockFilter === 'low' ? 'all' : 'low') . "'); \$set('statusFilter', 'all')"],
            ['label' => 'Out of Stock', 'value' => $outOfStockCount, 'color' => 'bg-red-500',     'ring' => 'ring-red-200',     'active' => $stockFilter === 'out',                              'click' => "\$set('stockFilter', '" . ($stockFilter === 'out' ? 'all' : 'out') . "'); \$set('statusFilter', 'all')"],
            ['label' => 'Not Tracked',  'value' => $untrackedCount,  'color' => 'bg-blue-500',    'ring' => 'ring-blue-200',    'active' => $stockFilter === 'untracked',                        'click' => "\$set('stockFilter', '" . ($stockFilter === 'untracked' ? 'all' : 'untracked') . "'); \$set('statusFilter', 'all')"],
        ];
    @endphp

    <div class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 lg:grid-cols-5 snap-x snap-mandatory sm:snap-none hide-scrollbar">
        @foreach ($statCards as $card)
            <button type="button" wire:click="{{ $card['click'] }}"
                    class="snap-start shrink-0 w-[42vw] sm:w-auto bg-white rounded-2xl p-4 border shadow-sm flex items-center gap-3 text-left transition
                           {{ $card['active'] ? 'border-transparent ring-2 ' . $card['ring'] : 'border-gray-100 hover:border-gray-300' }}">
                <div class="w-2.5 h-2.5 rounded-full {{ $card['color'] }} shrink-0"></div>
                <div class="min-w-0">
                    <p class="text-[11px] text-gray-500 font-bold uppercase tracking-wide truncate">{{ $card['label'] }}</p>
                    <p class="text-xl font-black text-gray-900">{{ $card['value'] }}</p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ============================================================
         Bulk action bar (only when something is selected)
    ============================================================ --}}
    @if (! empty($selectedIds))
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-2.5 rounded-xl bg-primary-50 text-primary-700 text-sm font-bold">
                {{ count($selectedIds) }} selected
            </span>

            <select wire:model.live="bulkAction"
                class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                <option value="">Bulk Action...</option>
                <option value="activate">Activate</option>
                <option value="deactivate">Deactivate</option>
                <option value="draft">Mark as draft</option>
                <option value="feature">Mark featured</option>
                <option value="unfeature">Unmark featured</option>
                <option value="delete">Delete</option>
            </select>

            @if ($bulkAction)
                <button type="button" wire:click="applyBulkAction"
                    @if ($bulkAction === 'delete') wire:confirm="Permanently delete {{ count($selectedIds) }} selected product(s)? This cannot be undone." @endif
                    class="px-4 py-2.5 text-sm font-bold text-white rounded-xl transition shadow-sm {{ $bulkAction === 'delete' ? 'bg-red-600 hover:bg-red-700' : 'bg-primary-600 hover:bg-primary-700' }}">
                    Apply
                </button>
            @endif

            <button type="button" wire:click="$set('selectedIds', []); $set('selectAll', false)"
                class="px-3 py-2.5 text-sm font-bold text-gray-400 hover:text-gray-700 transition">
                Clear selection
            </button>
        </div>
    @endif

    {{-- ============================================================
         Filters
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4">
        <div class="flex flex-col lg:flex-row gap-3 lg:items-center lg:flex-wrap">

            {{-- Search --}}
            <div class="relative flex-1 min-w-[200px]">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, slug, category or tag"
                    class="w-full pl-9 pr-9 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
                @if ($search)
                    <button type="button" wire:click="$set('search', '')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>

            {{-- Category --}}
            <x-admin.filter-dropdown label="Category" :active="$categoryFilter !== ''">
                <div class="space-y-1 max-h-64 overflow-y-auto">
                    <button type="button" wire:click="$set('categoryFilter', '')"
                        class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $categoryFilter === '' ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                        All categories
                    </button>
                    @foreach ($categories as $cat)
                        <button type="button" wire:click="$set('categoryFilter', '{{ $cat->id }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ (string) $categoryFilter === (string) $cat->id ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $cat->name }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            {{-- Status --}}
            <x-admin.filter-dropdown label="Status" :active="$statusFilter !== 'all'">
                <div class="space-y-1">
                    @foreach (['all' => 'All statuses', 'published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $val => $label)
                        <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $statusFilter === $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            {{-- Stock --}}
            <x-admin.filter-dropdown label="Stock" :active="$stockFilter !== 'all'">
                <div class="space-y-1">
                    @foreach (['all' => 'All stock', 'low' => '⚠ Low stock', 'out' => '✕ Out of stock', 'untracked' => '∞ Not tracked'] as $val => $label)
                        <button type="button" wire:click="$set('stockFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $stockFilter === $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            {{-- Featured --}}
            <x-admin.filter-dropdown label="Featured" :active="$featuredFilter !== ''">
                <div class="space-y-1">
                    @foreach (['' => 'Any', '1' => 'Featured only', '0' => 'Not featured'] as $val => $label)
                        <button type="button" wire:click="$set('featuredFilter', '{{ $val }}')"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold {{ $featuredFilter === (string) $val ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </x-admin.filter-dropdown>

            {{-- Flash sale --}}
            <label class="flex items-center gap-2 px-3 py-2.5 rounded-xl border cursor-pointer whitespace-nowrap select-none transition
                          {{ $flashSaleFilter ? 'border-orange-300 bg-orange-50' : 'border-gray-200 bg-gray-50' }}">
                <input type="checkbox" wire:model.live="flashSaleFilter" value="1"
                       class="w-4 h-4 rounded border-gray-300 text-orange-500 focus:ring-orange-500">
                <svg class="w-3.5 h-3.5 {{ $flashSaleFilter ? 'text-orange-500' : 'text-gray-400' }}" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                </svg>
                <span class="text-sm font-semibold text-gray-700">Flash sale</span>
            </label>

            {{-- Sort (mobile/tablet only — desktop sorts from the table headers) --}}
            <select wire:change="applySort($event.target.value)"
                class="lg:hidden px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                @foreach ([
                    'created_at:desc'     => 'Newest',
                    'created_at:asc'      => 'Oldest',
                    'name:asc'            => 'Name A–Z',
                    'name:desc'           => 'Name Z–A',
                    'base_price:asc'      => 'Price ↑',
                    'base_price:desc'     => 'Price ↓',
                    'stock_quantity:asc'  => 'Stock ↑',
                    'stock_quantity:desc' => 'Stock ↓',
                ] as $val => $label)
                    <option value="{{ $val }}" @selected($sortField . ':' . $sortDirection === $val)>{{ $label }}</option>
                @endforeach
            </select>

            {{-- Clear --}}
            @if ($search || $categoryFilter !== '' || $statusFilter !== 'all' || $stockFilter !== 'all' || $featuredFilter !== '' || $flashSaleFilter || $sortField !== 'created_at' || $sortDirection !== 'desc')
                <button type="button" wire:click="resetFilters"
                    class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-bold text-gray-500 hover:bg-gray-50 transition whitespace-nowrap">
                    Clear filters
                </button>
            @endif
        </div>
    </div>

    {{-- ============================================================
         MOBILE / TABLET — Card list (< lg)
    ============================================================ --}}
    <div class="lg:hidden space-y-3">
        @forelse ($products as $product)
            @php $thumbUrl = $product->primary_image_url; @endphp
            <div wire:key="pcard-{{ $product->id }}"
                 class="bg-white rounded-2xl border shadow-sm p-4
                        {{ in_array((string) $product->id, $selectedIds) ? 'border-primary-300 ring-1 ring-primary-100' : 'border-gray-100' }}">

                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $product->id }}"
                        class="w-4 h-4 mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">

                    @if ($thumbUrl)
                        <img src="{{ $thumbUrl }}" alt="{{ $product->name }}"
                             class="w-14 h-14 rounded-xl object-cover border border-gray-100 shrink-0">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-gray-100 border border-gray-100 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-black text-gray-900 truncate">{{ $product->name }}</p>
                                <p class="text-[11px] text-gray-400 truncate">{{ $product->category->name ?? 'Uncategorized' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                @if ($product->discount_price)
                                    <p class="text-sm font-bold text-primary-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-900">৳{{ number_format($product->base_price, 2) }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            @include('livewire.admin.partials.product-stock-pill', ['product' => $product])
                            <button type="button" wire:click="toggleActive({{ $product->id }})"
                                class="text-[10px] font-bold px-2 py-1 rounded-md border {{ $product->is_active ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-600 border-red-200' }}">
                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                            </button>
                            <x-admin.status-pill :status="$product->status" :map="['published' => 'bg-green-100 text-green-800', 'draft' => 'bg-gray-200 text-gray-700', 'archived' => 'bg-amber-100 text-amber-800']" />
                            @if ($product->is_flash_sale)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-orange-50 text-orange-600 border border-orange-200">⚡ Flash</span>
                            @endif
                        </div>

                        <div class="flex gap-2 mt-3">
                            <a href="{{ route('admin.products.edit', $product->id) }}"
                                class="flex-1 text-center text-primary-600 text-xs font-bold bg-primary-50 active:bg-primary-100 px-3 py-2.5 rounded-xl transition">
                                Edit
                            </a>
                            <a href="{{ route('product.detail', $product->slug) }}" target="_blank"
                                class="flex-1 text-center text-indigo-600 text-xs font-bold bg-indigo-50 active:bg-indigo-100 px-3 py-2.5 rounded-xl transition">
                                View
                            </a>
                            <button type="button" wire:click="duplicate({{ $product->id }})"
                                class="flex-1 text-center text-gray-600 text-xs font-bold bg-gray-50 active:bg-gray-100 px-3 py-2.5 rounded-xl transition">
                                Copy
                            </button>
                            <button type="button" wire:click="delete({{ $product->id }})"
                                wire:confirm="Delete this product entirely?"
                                class="flex-1 text-center text-red-600 text-xs font-bold bg-red-50 active:bg-red-100 px-3 py-2.5 rounded-xl transition">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                No products match your filters.
                <a href="{{ route('admin.products.create') }}" class="text-primary-600 hover:underline ml-1">Add one now</a>.
            </div>
        @endforelse
    </div>

    {{-- ============================================================
         DESKTOP — Sortable table (lg and up)
    ============================================================ --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <x-admin.th-sort field="name" label="Product" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Category</th>
                        <x-admin.th-sort field="base_price" label="Price" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="stock_quantity" label="Stock" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="is_active" label="Status" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <x-admin.th-sort field="created_at" label="Added" :sortField="$sortField" :sortDirection="$sortDirection" />
                        <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $product)
                        @php $thumbUrl = $product->primary_image_url; @endphp
                        <tr wire:key="prow-{{ $product->id }}"
                            class="hover:bg-gray-50 transition-colors {{ in_array((string) $product->id, $selectedIds) ? 'bg-primary-50/30' : '' }}">

                            <td class="px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $product->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>

                            {{-- Product --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($thumbUrl)
                                        <img src="{{ $thumbUrl }}" alt="{{ $product->name }}"
                                             class="w-11 h-11 rounded-xl object-cover border border-gray-100 flex-shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-gray-100 border border-gray-100 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('admin.products.edit', $product->id) }}"
                                               class="text-sm font-black text-gray-900 hover:text-primary-600 transition truncate max-w-[260px]">
                                                {{ $product->name }}
                                            </a>
                                            <button type="button" wire:click="toggleFeatured({{ $product->id }})"
                                                title="{{ $product->is_featured ? 'Featured — click to remove' : 'Click to feature' }}"
                                                class="shrink-0 transition {{ $product->is_featured ? 'text-amber-400 hover:text-amber-500' : 'text-gray-200 hover:text-amber-300' }}">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            </button>
                                            @if ($product->is_flash_sale)
                                                <span title="Flash sale" class="shrink-0 text-orange-500">
                                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/></svg>
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] font-mono text-gray-400 mt-0.5 truncate max-w-[260px]">/{{ $product->slug }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="px-5 py-3.5 text-sm text-gray-600 font-medium">
                                {{ $product->category->name ?? '—' }}
                            </td>

                            {{-- Price --}}
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($product->discount_price)
                                    <p class="text-sm font-black text-primary-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                                @else
                                    <p class="text-sm font-black text-gray-900">৳{{ number_format($product->base_price, 2) }}</p>
                                @endif
                            </td>

                            {{-- Stock --}}
                            <td class="px-5 py-3.5">
                                @include('livewire.admin.partials.product-stock-pill', ['product' => $product])
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-3.5">
                                <div class="flex flex-col items-start gap-1.5">
                                    <button type="button" wire:click="toggleActive({{ $product->id }})"
                                        title="Click to {{ $product->is_active ? 'deactivate' : 'activate' }}"
                                        class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full border transition
                                               {{ $product->is_active ? 'bg-green-50 text-green-700 border-green-200 hover:bg-green-100' : 'bg-red-50 text-red-600 border-red-200 hover:bg-red-100' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $product->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $product->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                    <x-admin.status-pill :status="$product->status" :map="['published' => 'bg-green-100 text-green-800', 'draft' => 'bg-gray-200 text-gray-700', 'archived' => 'bg-amber-100 text-amber-800']" />
                                </div>
                            </td>

                            {{-- Added --}}
                            <td class="px-5 py-3.5 text-sm text-gray-500 whitespace-nowrap">
                                {{ $product->created_at?->format('M j, Y') }}
                            </td>

                            {{-- Actions (icons) --}}
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('product.detail', $product->slug) }}" target="_blank" title="View on store"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="{{ route('admin.products.edit', $product->id) }}" title="Edit"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <button type="button" wire:click="duplicate({{ $product->id }})" title="Duplicate"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                                <button type="button" wire:click="delete({{ $product->id }})"
                                    wire:confirm="Delete this product entirely?" title="Delete"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center text-gray-500 font-medium">
                                No products match your filters.
                                <a href="{{ route('admin.products.create') }}" class="text-primary-600 hover:underline ml-1">Add one now</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($products->hasPages())
        <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
            {{ $products->links() }}
        </div>
    @endif
</div>

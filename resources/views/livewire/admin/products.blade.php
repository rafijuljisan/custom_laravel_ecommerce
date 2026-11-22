@php
    $money = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));

    // [label, dot colour, text colour]
    $stockInfo = function ($p) {
        if (! $p->track_stock) {
            return ['Not tracked', 'bg-gray-300', 'text-gray-500'];
        }
        if ($p->stock_quantity <= 0) {
            return ['Out of stock', 'bg-red-500', 'text-red-600'];
        }
        if ($p->stock_quantity <= $p->low_stock_threshold) {
            return ['Low · ' . $p->stock_quantity, 'bg-amber-500', 'text-amber-600'];
        }

        return [$p->stock_quantity . ' in stock', 'bg-green-500', 'text-gray-700'];
    };

    $statusClasses = [
        'published' => 'bg-green-50 text-green-700',
        'draft'     => 'bg-gray-100 text-gray-600',
        'archived'  => 'bg-amber-50 text-amber-700',
    ];

    $selectCls = 'h-9 rounded-lg border border-gray-200 bg-white px-3 pr-8 text-sm text-gray-700 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';

    $tabs = [
        ['label' => 'Total',        'value' => $totalCount,      'active' => $statusFilter === 'all' && $stockFilter === 'all', 'click' => "\$set('statusFilter', 'all'); \$set('stockFilter', 'all')"],
        ['label' => 'Published',    'value' => $publishedCount,  'active' => $statusFilter === 'published',                     'click' => "\$set('statusFilter', '" . ($statusFilter === 'published' ? 'all' : 'published') . "'); \$set('stockFilter', 'all')"],
        ['label' => 'Low Stock',    'value' => $lowStockCount,   'active' => $stockFilter === 'low',                            'click' => "\$set('stockFilter', '" . ($stockFilter === 'low' ? 'all' : 'low') . "'); \$set('statusFilter', 'all')"],
        ['label' => 'Out of Stock', 'value' => $outOfStockCount, 'active' => $stockFilter === 'out',                            'click' => "\$set('stockFilter', '" . ($stockFilter === 'out' ? 'all' : 'out') . "'); \$set('statusFilter', 'all')"],
        ['label' => 'Not Tracked',  'value' => $untrackedCount,  'active' => $stockFilter === 'untracked',                      'click' => "\$set('stockFilter', '" . ($stockFilter === 'untracked' ? 'all' : 'untracked') . "'); \$set('statusFilter', 'all')"],
    ];

    $columns = [
        ['field' => 'name',           'label' => 'Product It', 'sortable' => true],
        ['field' => null,             'label' => 'Category',   'sortable' => false],
        ['field' => 'base_price',     'label' => 'Price',      'sortable' => true],
        ['field' => 'stock_quantity', 'label' => 'Stock',      'sortable' => true],
        ['field' => 'is_active',      'label' => 'Status',     'sortable' => true],
        ['field' => 'created_at',     'label' => 'Added',      'sortable' => true],
    ];
    $columns[0]['label'] = 'Product';

    $hasActiveFilters = $search || $categoryFilter !== '' || $statusFilter !== 'all' || $stockFilter !== 'all'
        || $featuredFilter !== '' || $flashSaleFilter || $sortField !== 'created_at' || $sortDirection !== 'desc';
@endphp

<div class="space-y-5">

    {{-- Page header --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Products</h1>
            <p class="mt-0.5 text-sm text-gray-500">Manage your catalog, prices, and stock</p>
        </div>

        <a href="{{ route('admin.products.create') }}"
           class="flex shrink-0 items-center gap-2 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="hidden sm:inline">Add product</span>
            <span class="sm:hidden">Add</span>
        </a>
    </div>

    <x-admin.flash-toast />

    {{-- Quick views (tabs) --}}
    <div class="flex items-center gap-1 overflow-x-auto border-b border-gray-200 hide-scrollbar">
        @foreach ($tabs as $tab)
            <button type="button" wire:click="{{ $tab['click'] }}"
                    class="inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition
                           {{ $tab['active'] ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                {{ $tab['label'] }}
                <span class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $tab['active'] ? 'bg-primary-50 text-primary-700' : 'bg-gray-100 text-gray-600' }}">{{ $tab['value'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-[220px] max-w-md flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, slug, category or tag"
                   class="h-9 w-full rounded-lg border border-gray-200 bg-white pl-9 pr-8 text-sm placeholder:text-gray-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
            @if ($search)
                <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500" aria-label="Clear search">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            @endif
        </div>

        <select wire:model.live="categoryFilter" class="{{ $selectCls }} w-full sm:w-44">
            <option value="">All categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="statusFilter" class="{{ $selectCls }} w-full sm:w-36">
            <option value="all">All statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
            <option value="archived">Archived</option>
        </select>

        <select wire:model.live="stockFilter" class="{{ $selectCls }} w-full sm:w-36">
            <option value="all">All stock</option>
            <option value="low">Low stock</option>
            <option value="out">Out of stock</option>
            <option value="untracked">Not tracked</option>
        </select>

        <select wire:model.live="featuredFilter" class="{{ $selectCls }} w-full sm:w-36">
            <option value="">Any featured</option>
            <option value="1">Featured only</option>
            <option value="0">Not featured</option>
        </select>

        <button type="button" wire:click="$set('flashSaleFilter', '{{ $flashSaleFilter ? '' : '1' }}')"
                class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-sm font-medium transition
                       {{ $flashSaleFilter ? 'border-orange-300 bg-orange-50 text-orange-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
            <svg class="h-3.5 w-3.5 {{ $flashSaleFilter ? 'text-orange-500' : 'text-gray-400' }}" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
            </svg>
            Flash sale
        </button>

        {{-- Sort (mobile / tablet only; desktop sorts from the table headers) --}}
        <select wire:change="applySort($event.target.value)" class="{{ $selectCls }} w-full sm:w-36 lg:hidden">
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

        @if ($hasActiveFilters)
            <button type="button" wire:click="resetFilters"
                    class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg px-3 text-sm font-medium text-gray-500 transition hover:bg-gray-100 hover:text-gray-800">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </button>
        @endif
    </div>

    {{-- Bulk bar --}}
    @if (! empty($selectedIds))
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-primary-100 bg-primary-50 px-3 py-2">
            <span class="mr-1 text-sm font-semibold text-primary-700">{{ count($selectedIds) }} selected</span>

            <select wire:model.live="bulkAction" class="{{ $selectCls }} h-8 py-0">
                <option value="">Bulk action…</option>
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
                        class="h-8 rounded-lg px-3 text-sm font-semibold text-white transition {{ $bulkAction === 'delete' ? 'bg-red-600 hover:bg-red-700' : 'bg-primary-600 hover:bg-primary-700' }}">
                    Apply
                </button>
            @endif

            <button type="button" wire:click="$set('selectedIds', []); $set('selectAll', false)"
                    class="h-8 rounded-lg px-2.5 text-sm font-medium text-gray-500 transition hover:text-gray-800">
                Clear
            </button>
        </div>
    @endif

    {{-- MOBILE / TABLET: compact card list (< lg) --}}
    <div class="space-y-2 lg:hidden">
        @forelse ($products as $product)
            @php
                $thumbUrl = $product->primary_image_url;
                $range    = $product->price_range;
                [$stockLabel, $stockDot, $stockText] = $stockInfo($product);
            @endphp
            <div wire:key="pcard-{{ $product->id }}"
                 x-data
                 @click="if (! $event.target.closest('a, button, input, label, select, textarea')) window.location.href = @js(route('admin.products.edit', $product->id))"
                 class="cursor-pointer rounded-xl border bg-white p-3 {{ in_array((string) $product->id, $selectedIds) ? 'border-primary-300 ring-1 ring-primary-100' : 'border-gray-200' }}">

                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $product->id }}"
                           class="mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-primary-600 focus:ring-primary-500">

                    @if ($thumbUrl)
                        <img src="{{ $thumbUrl }}" alt="{{ $product->name }}" class="h-12 w-12 shrink-0 rounded-lg border border-gray-100 object-cover">
                    @else
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-gray-100 bg-gray-100">
                            <svg class="h-5 w-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="block truncate text-sm font-medium text-gray-900">{{ $product->name }}</a>
                                <p class="truncate text-xs text-gray-400">{{ $product->category->name ?? 'Uncategorized' }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                @if ($range)
                                    <p class="text-sm font-semibold text-gray-900">{{ $money($range['min']) }} – {{ $money($range['max']) }}</p>
                                @elseif ($product->discount_price)
                                    <p class="text-sm font-semibold text-primary-600">{{ $money($product->discount_price) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">{{ $money($product->base_price) }}</p>
                                @else
                                    <p class="text-sm font-semibold text-gray-900">{{ $money($product->base_price) }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                            <span class="inline-flex items-center gap-1.5 text-xs {{ $stockText }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $stockDot }}"></span>{{ $stockLabel }}
                            </span>
                            <span class="rounded-md px-1.5 py-0.5 text-[11px] font-medium capitalize {{ $statusClasses[$product->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $product->status }}</span>
                            @if (! $product->is_active)
                                <span class="rounded-md bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-600">Inactive</span>
                            @endif
                            @if ($product->is_flash_sale)
                                <span class="rounded-md bg-orange-50 px-1.5 py-0.5 text-[11px] font-medium text-orange-600">⚡ Flash</span>
                            @endif
                        </div>

                        <div class="mt-2.5 flex items-center gap-1 border-t border-gray-100 pt-2">
                            <button type="button" wire:click="toggleActive({{ $product->id }})"
                                    class="rounded-md px-2.5 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-100">
                                {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                            <a href="{{ route('product.detail', $product->slug) }}" target="_blank"
                               class="rounded-md px-2.5 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-100">View</a>
                            <button type="button" wire:click="duplicate({{ $product->id }})"
                                    class="rounded-md px-2.5 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-100">Copy</button>
                            <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="Delete this product entirely?"
                                    class="ml-auto rounded-md px-2.5 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-50">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center text-sm text-gray-500">
                No products match your filters.
                <a href="{{ route('admin.products.create') }}" class="ml-1 text-primary-600 hover:underline">Add one now</a>.
            </div>
        @endforelse
    </div>

    {{-- DESKTOP: dense sortable table (lg and up) --}}
    <div class="hidden overflow-hidden rounded-xl border border-gray-200 bg-white lg:block">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/70 text-left text-xs font-semibold text-gray-600">
                        <th class="w-10 px-3 py-2.5">
                            <input type="checkbox" wire:model.live="selectAll"
                                   class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        </th>

                        @foreach ($columns as $col)
                            <th class="px-3 py-2.5">
                                @if ($col['sortable'])
                                    @php $isSorted = $sortField === $col['field']; @endphp
                                    <button type="button" wire:click="sortBy('{{ $col['field'] }}')"
                                            class="inline-flex items-center gap-1 transition hover:text-gray-900 {{ $isSorted ? 'text-gray-900' : '' }}">
                                        {{ $col['label'] }}
                                        <span class="text-[10px] leading-none {{ $isSorted ? 'text-primary-600' : 'text-gray-300' }}">
                                            {{ $isSorted ? ($sortDirection === 'asc' ? '↑' : '↓') : '↕' }}
                                        </span>
                                    </button>
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                        @endforeach

                        <th class="px-3 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $product)
                        @php
                            $thumbUrl = $product->primary_image_url;
                            $range    = $product->price_range;
                            [$stockLabel, $stockDot, $stockText] = $stockInfo($product);
                        @endphp
                        <tr wire:key="prow-{{ $product->id }}"
                            x-data
                            @click="if (! $event.target.closest('a, button, input, label, select, textarea')) window.location.href = @js(route('admin.products.edit', $product->id))"
                            class="cursor-pointer transition-colors hover:bg-gray-50 {{ in_array((string) $product->id, $selectedIds) ? 'bg-primary-50/40' : '' }}">

                            <td class="px-3 py-2">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $product->id }}"
                                       class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            </td>

                            {{-- Product --}}
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-3">
                                    @if ($thumbUrl)
                                        <img src="{{ $thumbUrl }}" alt="{{ $product->name }}" class="h-10 w-10 shrink-0 rounded-lg border border-gray-100 object-cover">
                                    @else
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-100 bg-gray-100">
                                            <svg class="h-4 w-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('admin.products.edit', $product->id) }}"
                                               class="max-w-[260px] truncate font-medium text-gray-900 transition hover:text-primary-600">{{ $product->name }}</a>

                                            <button type="button" wire:click="toggleFeatured({{ $product->id }})"
                                                    title="{{ $product->is_featured ? 'Featured — click to remove' : 'Click to feature' }}"
                                                    class="shrink-0 transition {{ $product->is_featured ? 'text-amber-400 hover:text-amber-500' : 'text-gray-300 hover:text-amber-300' }}">
                                                <svg class="h-3.5 w-3.5" fill="{{ $product->is_featured ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" viewBox="0 0 20 20"><path stroke-linejoin="round" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            </button>

                                            @if ($product->is_flash_sale)
                                                <span title="Flash sale" class="shrink-0 text-orange-500">
                                                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/></svg>
                                                </span>
                                            @endif
                                        </div>
                                        <p class="max-w-[260px] truncate font-mono text-[11px] text-gray-400">/{{ $product->slug }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="px-3 py-2 text-gray-600">{{ $product->category->name ?? '—' }}</td>

                            {{-- Price --}}
                            <td class="whitespace-nowrap px-3 py-2">
                                @if ($range)
                                    <p class="font-semibold text-gray-900">{{ $money($range['min']) }} – {{ $money($range['max']) }}</p>
                                    <p class="text-[11px] text-gray-400">{{ $product->variants->count() }} variants</p>
                                @elseif ($product->discount_price)
                                    <p class="font-semibold text-primary-600">{{ $money($product->discount_price) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">{{ $money($product->base_price) }}</p>
                                @else
                                    <p class="font-semibold text-gray-900">{{ $money($product->base_price) }}</p>
                                @endif
                            </td>

                            {{-- Stock --}}
                            <td class="whitespace-nowrap px-3 py-2">
                                <span class="inline-flex items-center gap-1.5 {{ $stockText }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $stockDot }}"></span>{{ $stockLabel }}
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="whitespace-nowrap px-3 py-2">
                                <div class="flex items-center gap-2.5">
                                    <button type="button" role="switch"
                                            aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                            wire:click="toggleActive({{ $product->id }})"
                                            title="{{ $product->is_active ? 'Active — click to deactivate' : 'Inactive — click to activate' }}"
                                            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition {{ $product->is_active ? 'bg-primary-600' : 'bg-gray-300' }}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition {{ $product->is_active ? 'translate-x-[18px]' : 'translate-x-0.5' }}"></span>
                                    </button>
                                    <span class="rounded-md px-2 py-0.5 text-xs font-medium capitalize {{ $statusClasses[$product->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $product->status }}</span>
                                </div>
                            </td>

                            {{-- Added --}}
                            <td class="whitespace-nowrap px-3 py-2 text-gray-500">{{ $product->created_at?->format('M j, Y') }}</td>

                            {{-- Actions --}}
                            <td class="whitespace-nowrap px-3 py-2 text-right">
                                <a href="{{ route('product.detail', $product->slug) }}" target="_blank" title="View on store"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="{{ route('admin.products.edit', $product->id) }}" title="Edit"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536M9 13l6.768-6.768a2 2 0 112.828 2.828L11.828 15.83a2 2 0 01-.89.514L7 17l.656-3.938a2 2 0 01.514-.89z"/></svg>
                                </a>
                                <button type="button" wire:click="duplicate({{ $product->id }})" title="Duplicate"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                                <button type="button" wire:click="delete({{ $product->id }})"
                                        wire:confirm="Delete this product entirely?" title="Delete"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">
                                No products match your filters.
                                <a href="{{ route('admin.products.create') }}" class="ml-1 text-primary-600 hover:underline">Add one now</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-gray-200 px-4 py-2.5">
                {{ $products->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>

    {{-- Pagination for the mobile card list --}}
    @if ($products->hasPages())
        <div class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 lg:hidden">
            {{ $products->links('livewire.admin.partials.pagination') }}
        </div>
    @endif
</div>

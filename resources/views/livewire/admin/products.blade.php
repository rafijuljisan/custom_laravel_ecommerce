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

    {{-- ── Stock Alert Banners ───────────────────────────────────────────────── --}}
    @if ($outOfStockCount > 0)
        <div class="mb-4 flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm font-medium shadow-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span><strong>{{ $outOfStockCount }} product(s) are out of stock.</strong>
                <button wire:click="$set('stockFilter', 'out')" class="underline ml-1 hover:text-red-900">View them →</button>
            </span>
        </div>
    @endif

    @if ($lowStockCount > 0)
        <div class="mb-4 flex items-center gap-3 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-700 rounded-xl text-sm font-medium shadow-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span><strong>{{ $lowStockCount }} product(s) are running low on stock.</strong>
                <button wire:click="$set('stockFilter', 'low')" class="underline ml-1 hover:text-amber-900">View them →</button>
            </span>
        </div>
    @endif

    {{-- Flash --}}
    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-medium shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- ── Stock Filter Tabs ─────────────────────────────────────────────────── --}}
    <div class="flex items-center gap-2 mb-4">
        @foreach (['all' => 'All Products', 'low' => '⚠ Low Stock', 'out' => '✕ Out of Stock'] as $val => $label)
            <button wire:click="$set('stockFilter', '{{ $val }}')"
                    class="px-4 py-2 text-xs font-bold rounded-xl border transition
                           {{ $stockFilter === $val
                               ? 'bg-gray-900 text-white border-gray-900'
                               : 'bg-white text-gray-600 border-gray-200 hover:border-gray-400' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- ── Products Table ────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-100">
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
                                @if ($product->stock_quantity <= 0)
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

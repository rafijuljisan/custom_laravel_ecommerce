<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Products</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your catalog, prices, and stock.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="px-4 py-2 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Product
        </a>
    </div>

    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-medium shadow-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-100">
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Price</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($product->getFirstMediaUrl('products', 'thumb'))
                                        <img src="{{ $product->getFirstMediaUrl('products', 'thumb') }}" class="w-10 h-10 rounded-lg object-cover border border-gray-100 flex-shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-100 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $product->name }}</p>
                                        <p class="text-[11px] font-mono text-gray-500 mt-0.5">/{{ $product->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 font-medium">{{ $product->category->name ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if($product->discount_price)
                                    <p class="text-sm font-bold text-primary-600">৳{{ number_format($product->discount_price, 2) }}</p>
                                    <p class="text-[11px] text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-900">৳{{ number_format($product->base_price, 2) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($product->is_active)
                                    <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">Active</span>
                                @else
                                    <span class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('product.detail', $product->slug) }}" target="_blank" class="text-sm font-bold text-gray-400 hover:text-gray-900 transition">View</a>
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="text-sm font-bold text-primary-600 hover:text-primary-800 transition">Edit</a>
                                <button wire:click="delete({{ $product->id }})" wire:confirm="Delete this product entirely?" class="text-sm font-bold text-red-500 hover:text-red-700 transition">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center text-gray-500 font-medium">No products found. <a href="{{ route('admin.products.create') }}" class="text-primary-600 hover:underline">Add one now</a>.</td>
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

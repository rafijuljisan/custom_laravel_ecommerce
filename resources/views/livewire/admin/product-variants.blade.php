<div>
    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-3 mb-1">
            <a href="{{ route('admin.products') }}"
               class="p-1.5 rounded-lg bg-white border border-gray-200 text-gray-400 hover:text-gray-700 hover:bg-gray-50 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Product Variants</h1>
                <p class="text-sm text-gray-500 mt-0.5">
                    {{ $product->name }}
                    <span class="text-gray-300 mx-1.5">·</span>
                    Base price: <span class="font-medium text-gray-700">৳{{ number_format($product->base_price, 2) }}</span>
                </p>
            </div>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ── LEFT: Add Variant Form ───────────────────────────── --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold text-gray-800">Add Variant</h2>
                        <p class="text-xs text-gray-400">Size, colour, weight, etc.</p>
                    </div>
                </div>

                <form wire:submit="save" class="px-5 py-5 space-y-4">

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">SKU</label>
                        <input type="text" wire:model="sku" placeholder="e.g. FACEWASH-100ML"
                            class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50 uppercase
                                   focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-normal
                                   placeholder-gray-300 tracking-wide">
                        @error('sku') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1.5">Attribute</label>
                            <input type="text" wire:model="attribute_name" placeholder="e.g. Size"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-gray-300">
                            @error('attribute_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1.5">Value</label>
                            <input type="text" wire:model="attribute_value" placeholder="e.g. 100ml"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition placeholder-gray-300">
                            @error('attribute_value') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1.5">Price Diff (৳)</label>
                            <input type="number" step="0.01" wire:model="price_adjustment" placeholder="0.00"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <p class="text-xs text-gray-400 mt-1">+ or − from base</p>
                            @error('price_adjustment') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1.5">Stock Qty</label>
                            <input type="number" wire:model="stock_quantity" placeholder="0"
                                class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            @error('stock_quantity') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Final price preview --}}
                    @if($price_adjustment != 0 && $product->base_price)
                        <div class="flex items-center justify-between px-3 py-2.5 bg-indigo-50 border border-indigo-100 rounded-lg">
                            <span class="text-xs text-gray-500">Final price preview</span>
                            <span class="text-sm font-bold text-indigo-600">
                                ৳{{ number_format($product->base_price + $price_adjustment, 2) }}
                            </span>
                        </div>
                    @endif

                    <button type="submit"
                        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold
                               rounded-lg transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Variant
                    </button>
                </form>
            </div>
        </div>

        {{-- ── RIGHT: Variants Table ────────────────────────────── --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="text-sm font-semibold text-gray-800">Variants</h2>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $variants->count() }} {{ Str::plural('variant', $variants->count()) }} for this product</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">SKU</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Variant</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Final Price</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Stock</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse ($variants as $variant)
                                <tr class="group hover:bg-gray-50 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-1 rounded">
                                            {{ $variant->sku }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="text-sm font-medium text-gray-800">{{ $variant->attribute_name }}</span>
                                        <span class="text-gray-400 mx-1">:</span>
                                        <span class="text-sm text-gray-600">{{ $variant->attribute_value }}</span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-sm font-bold text-indigo-600">
                                            ৳{{ number_format($product->base_price + $variant->price_adjustment, 2) }}
                                        </p>
                                        @if($variant->price_adjustment != 0)
                                            <p class="text-xs text-gray-400">
                                                {{ $variant->price_adjustment > 0 ? '+' : '' }}৳{{ $variant->price_adjustment }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if($variant->stock_quantity > 10)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                                                {{ $variant->stock_quantity }} in stock
                                            </span>
                                        @elseif($variant->stock_quantity > 0)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700">
                                                Only {{ $variant->stock_quantity }} left
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-600">
                                                Out of stock
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button
                                            wire:click="delete({{ $variant->id }})"
                                            wire:confirm="Delete this variant?"
                                            class="text-xs text-red-500 hover:text-red-700 font-medium hover:underline transition">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-16 text-center">
                                        <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                            <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                            </svg>
                                        </div>
                                        <p class="text-sm font-medium text-gray-400">No variants yet</p>
                                        <p class="text-xs text-gray-300 mt-0.5">Add sizes, colours or weights using the form</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>

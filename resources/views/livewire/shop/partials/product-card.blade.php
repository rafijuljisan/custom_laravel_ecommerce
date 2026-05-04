<div class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all overflow-hidden flex flex-col">

    {{-- Image --}}
    <a href="{{ route('product.detail', $product->slug) }}" class="block relative overflow-hidden aspect-square bg-gray-50">
        @if ($product->getFirstMediaUrl('products', 'thumb'))
            <img src="{{ $product->getFirstMediaUrl('products', 'thumb') }}"
                 alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-300">
                <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        @endif

        {{-- Badges --}}
        <div class="absolute top-2 left-2 flex flex-col gap-1">
            @if ($product->is_featured)
                <span class="bg-yellow-400 text-yellow-900 text-[10px] font-bold px-2 py-0.5 rounded-full">Featured</span>
            @endif
            @if ($product->discount_price)
                <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                    -{{ $product->discount_percent }}%
                </span>
            @endif
        </div>
    </a>

    {{-- Info --}}
    <div class="p-3 sm:p-4 flex flex-col flex-1">
        <p class="text-xs text-indigo-500 font-medium mb-1">{{ $product->category->name ?? '' }}</p>
        <a href="{{ route('product.detail', $product->slug) }}"
           class="text-sm font-semibold text-gray-900 hover:text-indigo-600 transition line-clamp-2 flex-1">
            {{ $product->name }}
        </a>

        {{-- Price --}}
        <div class="mt-2 flex items-center gap-2">
            <span class="text-base font-bold text-gray-900">৳{{ number_format($product->selling_price, 2) }}</span>
            @if ($product->discount_price)
                <span class="text-xs text-gray-400 line-through">৳{{ number_format($product->base_price, 2) }}</span>
            @endif
        </div>

        {{-- Buttons --}}
        <div class="mt-3 grid grid-cols-2 gap-2">
            <button wire:click="addToCart({{ $product->id }})"
                    class="text-xs font-semibold text-indigo-600 border border-indigo-200 hover:bg-indigo-50 px-2 py-2 rounded-xl transition text-center">
                + Cart
            </button>
            <a href="{{ route('product.detail', $product->slug) }}"
               class="text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 px-2 py-2 rounded-xl transition text-center">
                Buy Now
            </a>
        </div>
    </div>
</div>

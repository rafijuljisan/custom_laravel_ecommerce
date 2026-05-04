<div class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col h-full relative">

    {{-- Image --}}
    <a href="{{ route('product.detail', $product->slug) }}" class="block relative overflow-hidden aspect-square bg-gray-50/50">
        @if ($product->getFirstMediaUrl('products', 'thumb'))
            <img src="{{ $product->getFirstMediaUrl('products', 'thumb') }}"
                 alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out">
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-300 bg-gray-100/50">
                <svg class="w-12 h-12 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        @endif

        {{-- Overlay on Hover --}}
        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/5 transition-colors duration-300"></div>

        {{-- Badges --}}
        <div class="absolute top-2.5 left-2.5 flex flex-col gap-1.5 z-10">
            @if ($product->is_featured)
                <span class="bg-yellow-400/90 backdrop-blur-sm text-yellow-900 text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow-sm uppercase tracking-wide">
                    Featured
                </span>
            @endif
            @if ($product->discount_price)
                <span class="bg-red-500/90 backdrop-blur-sm text-white text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow-sm">
                    -{{ $product->discount_percent }}% OFF
                </span>
            @endif
        </div>
    </a>

    {{-- Info --}}
    <div class="p-4 flex flex-col flex-1">
        {{-- Category --}}
        <p class="text-[11px] font-semibold text-primary-600 tracking-wider uppercase mb-1.5 opacity-80">
            {{ $product->category->name ?? 'General' }}
        </p>

        {{-- Title --}}
        <a href="{{ route('product.detail', $product->slug) }}"
           class="text-sm sm:text-base font-bold text-gray-800 hover:text-primary-600 transition-colors line-clamp-2 flex-1 leading-snug">
            {{ $product->name }}
        </a>

        {{-- Price --}}
        <div class="mt-3 flex flex-wrap items-baseline gap-2">
            {{-- Main Price (Shows Discount if available, otherwise Base) --}}
            <span class="text-lg font-extrabold text-gray-900 tracking-tight">
                ৳{{ number_format($product->discount_price ?? $product->base_price, 2) }}
            </span>

            {{-- Crossed out Base Price (Only shows if there is a discount) --}}
            @if ($product->discount_price && $product->discount_price < $product->base_price)
                <span class="text-xs font-medium text-gray-400 line-through decoration-gray-300">
                    ৳{{ number_format($product->base_price, 2) }}
                </span>
            @endif
        </div>

        {{-- Buttons --}}
        <div class="mt-4 flex items-center gap-2.5">

            {{-- Add to Cart (Icon only on mobile, Icon + Text on sm and up) --}}
            {{-- Add to Cart (Icon only on mobile, Icon + Text on sm and up) --}}
            <button wire:click="addToCart({{ $product->id }})"
                    wire:loading.attr="disabled"
                    wire:target="addToCart({{ $product->id }})"
                    class="relative shrink-0 flex items-center justify-center text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 disabled:opacity-70 w-10 sm:w-auto sm:px-3 py-2.5 rounded-xl transition duration-300 overflow-hidden">

                {{-- Default State --}}
                <span wire:loading.remove wire:target="addToCart({{ $product->id }})" class="flex items-center justify-center gap-1.5">
                    {{-- Bag Plus Icon --}}
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 12v6m3-3H9" />
                    </svg>
                    <span class="hidden sm:inline">Cart</span>
                </span>

                {{-- Loading State --}}
                <span wire:loading wire:target="addToCart({{ $product->id }})" class="flex items-center justify-center gap-1.5">
                    <svg class="animate-spin w-5 h-5 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span class="hidden sm:inline">Adding...</span>
                </span>
            </button>

            {{-- Buy Now (Takes up remaining space) --}}
            {{-- Buy Now (Solid Style) --}}
            <a href="{{ route('product.detail', $product->slug) }}"
               class="flex-1 flex items-center justify-center gap-1 text-[11px] sm:text-xs font-bold text-white bg-primary-600 hover:bg-primary-700 shadow-sm hover:shadow px-1.5 sm:px-2 py-2.5 rounded-xl transition duration-300 whitespace-nowrap">
                Buy Now
                {{-- Arrow icon hidden on mobile to save space --}}
                <svg class="w-3.5 h-3.5 shrink-0 hidden min-[380px]:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    </div>
</div>

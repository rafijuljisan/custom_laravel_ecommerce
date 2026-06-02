<div class="relative w-full" x-data="{ open: true }" @click.away="open = false">

    {{-- Search Input Bar --}}
    <div class="flex w-full rounded-md border border-gray-300 overflow-hidden focus-within:ring-1 focus-within:ring-primary-600 focus-within:border-primary-600 bg-white relative z-50">
        <input type="text"
               wire:model.live.debounce.300ms="searchQuery"
               @focus="open = true"
               placeholder="I am shopping for..."
               class="w-full px-4 py-2.5 text-sm outline-none text-gray-700 placeholder-gray-400"
               @keydown.enter="$wire.submitSearch()">

        <button wire:click="submitSearch" class="bg-primary-600 text-white px-5 sm:px-6 py-2.5 hover:bg-primary-700 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </button>
    </div>

    {{-- Live Search Results Dropdown --}}
    @if(!empty($searchQuery) && count($results) > 0)
        <div x-show="open" x-cloak class="absolute left-0 right-0 top-full mt-2 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-[60]">
            <ul class="divide-y divide-gray-100 max-h-[60vh] overflow-y-auto">
                @foreach($results as $product)
                    <li>
                        <a href="{{ route('product.detail', $product->slug) }}" class="flex items-center gap-3 p-3 hover:bg-gray-50 transition group">
                            {{-- Product Image --}}
                            @if($product->primary_image_url)
                                <img src="{{ $product->primary_image_url }}" class="w-12 h-12 object-cover rounded-lg border border-gray-100 bg-white">
                            @else
                                <div class="w-12 h-12 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                            @endif

                            {{-- Product Details --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-800 line-clamp-1 group-hover:text-primary-600 transition-colors">{{ $product->name }}</p>
                                <p class="text-xs font-bold text-primary-600 mt-0.5">৳{{ number_format($product->effective_price, 2) }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="p-2 border-t border-gray-100 bg-gray-50/80">
                <button wire:click="submitSearch" class="w-full text-center text-[11px] font-black text-primary-600 hover:text-primary-800 uppercase tracking-widest py-1.5 rounded-lg hover:bg-primary-50 transition">
                    View All Results &rarr;
                </button>
            </div>
        </div>
    @elseif(!empty($searchQuery) && strlen($searchQuery) > 1 && count($results) === 0)
        <div x-show="open" x-cloak class="absolute left-0 right-0 top-full mt-2 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-[60] p-6 text-center">
            <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <p class="text-sm text-gray-500 font-medium">No products found for "<span class="text-gray-900">{{ $searchQuery }}</span>"</p>
        </div>
    @endif
</div>

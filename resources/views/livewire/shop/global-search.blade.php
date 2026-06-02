<div class="relative w-full max-w-2xl mx-auto"
     x-data="{
         phrases: [
             'Search Mustard Oil...',
             'Search Fresh Groceries...',
             'Search Organic Honey...',
             'Search Premium Tea...'
         ],
         placeholderText: '',
         phraseIndex: 0,
         charIndex: 0,
         isDeleting: false,

         type() {
             let currentPhrase = this.phrases[this.phraseIndex];

             if (this.isDeleting) {
                 this.placeholderText = currentPhrase.substring(0, this.charIndex - 1);
                 this.charIndex--;
             } else {
                 this.placeholderText = currentPhrase.substring(0, this.charIndex + 1) + '|';
                 this.charIndex++;
             }

             let speed = this.isDeleting ? 40 : 100;

             if (!this.isDeleting && this.charIndex === currentPhrase.length) {
                 speed = 2000;
                 this.isDeleting = true;
             } else if (this.isDeleting && this.charIndex === 0) {
                 this.isDeleting = false;
                 this.phraseIndex = (this.phraseIndex + 1) % this.phrases.length;
                 speed = 500;
             }

             setTimeout(() => this.type(), speed);
         }
     }"
     x-init="type()">

    {{-- The Search Form --}}
    {{-- Added ="search" back so hitting Enter works --}}
    <form wire:submit.prevent="search"
          class="flex items-center w-full h-[46px] bg-white rounded-full border border-primary-500 shadow-sm pr-2 pl-4 focus-within:ring-2 focus-within:ring-primary-100 focus-within:border-primary-600 transition-all duration-300">

        {{-- Search Input --}}
        <input type="text"
               wire:model.live.debounce.300ms="query"
               :placeholder="placeholderText"
               class="flex-1 bg-transparent border-none focus:ring-0 p-0 text-sm text-gray-800 placeholder-gray-400 outline-none w-full"
               autocomplete="off">

        {{-- Circular Submit Button --}}
        <button type="submit"
                class="w-[34px] h-[34px] flex-shrink-0 bg-gray-50 hover:bg-gray-100 rounded-full flex items-center justify-center text-gray-500 hover:text-primary-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </button>
    </form>

    {{-- Dropdown Live Results --}}
    @if(!empty($query))
        <div class="absolute top-full left-0 w-full mt-2 bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden z-50">

            @if(count($results) > 0)
                <div class="flex flex-col">
                    {{-- Product Loop --}}
                    @foreach($results as $product)
                        <a href="{{ route('product.detail', $product->slug ?? $product->id) }}" class="p-3 hover:bg-gray-50 border-b border-gray-50 last:border-0 flex items-center gap-3 transition-colors">
                            {{-- Product Image Thumbnail --}}
                            @if($product->primary_image_url)
                                <img src="{{ $product->primary_image_url }}" class="w-10 h-10 rounded-lg object-cover border border-gray-100 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center shrink-0 border border-gray-100">
                                    <span class="text-xl">📦</span>
                                </div>
                            @endif

                            {{-- Product Title & Price --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $product->name }}</p>
                                <p class="text-xs font-black text-primary-600 mt-0.5">৳{{ number_format($product->selling_price, 2) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                {{-- View All Link --}}
                <button wire:click="search" class="w-full p-3 bg-gray-50/50 hover:bg-gray-50 text-xs font-bold text-primary-600 text-center transition-colors">
                    View all results for "{{ $query }}" &rarr;
                </button>
            @else
                {{-- Empty State --}}
                <div class="p-6 text-center text-sm text-gray-500">
                    No products found for "<span class="font-bold text-gray-900">{{ $query }}</span>"
                </div>
            @endif

        </div>
    @endif
</div>

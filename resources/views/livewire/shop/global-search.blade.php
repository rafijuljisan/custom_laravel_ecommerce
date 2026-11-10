@php
    // Same setting key as the layout/home/product-card — kept consistent.
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
@endphp
<div class="relative w-full max-w-2xl mx-auto"
     x-data="{
         focused: false,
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
     x-init="type()"
     @click.away="focused = false">

    {{-- The Search Form --}}
    <form wire:submit.prevent="search"
          class="{{ in_array($theme, ['caravan', 'glass'], true)
                ? 'cv-sform'
                : 'flex items-center w-full h-[46px] ' . ($theme === 'ocean' ? 'glass-water-subtle' : 'bg-white') . ' rounded-full border border-primary-500 shadow-sm pr-2 pl-4 focus-within:ring-2 focus-within:ring-primary-100 focus-within:border-primary-600 transition-all duration-300' }}">

        {{-- Search Input --}}
        <input type="text"
               wire:model.live.debounce.300ms="query"
               @focus="focused = true"
               :placeholder="placeholderText"
               class="flex-1 bg-transparent border-none focus:ring-0 p-0 text-sm {{ $theme === 'ocean' ? 'text-white placeholder-white/50' : 'text-gray-800 placeholder-gray-400' }} outline-none w-full"
               autocomplete="off">

        {{-- Advanced filters toggle --}}
        <button type="button" wire:click="toggleAdvanced"
                class="w-[34px] h-[34px] flex-shrink-0 rounded-full flex items-center justify-center transition-colors mr-1
                       {{ $showAdvanced ? 'bg-primary-600 text-white' : 'bg-gray-50 hover:bg-gray-100 text-gray-500 hover:text-primary-600' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 8h12M9 12h6M11 16h2"/>
            </svg>
        </button>

        {{-- Circular Submit Button --}}
        <button type="submit"
                class="w-[34px] h-[34px] flex-shrink-0 bg-gray-50 hover:bg-gray-100 rounded-full flex items-center justify-center text-gray-500 hover:text-primary-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </button>
    </form>

    {{-- ═══════════════════════════════════════════════════════════════════
         Advanced Filters Panel
    ═══════════════════════════════════════════════════════════════════ --}}
    @if ($showAdvanced)
        <div class="absolute top-full left-0 w-full mt-2 {{ $theme === 'ocean' ? 'glass-water' : ($theme === 'glass' ? 'gl-sdd cv-page' : 'bg-white border border-gray-100') }} {{ $theme === 'caravan' ? 'cv-page cv-solid' : '' }} rounded-2xl shadow-xl p-5 z-50">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-1.5">Category</label>
                    <select wire:model="category" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-1.5">Minimum Rating</label>
                    <select wire:model="minRating" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="">Any Rating</option>
                        <option value="4">4★ & up</option>
                        <option value="3">3★ & up</option>
                        <option value="2">2★ & up</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-1.5">Min Price (৳)</label>
                    <input type="number" wire:model="min_price" min="0" placeholder="0"
                           class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-1.5">Max Price (৳)</label>
                    <input type="number" wire:model="max_price" min="0" placeholder="Any"
                           class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>
            </div>

            <div class="flex items-center gap-5 mt-4">
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                    <input type="checkbox" wire:model="inStockOnly" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    In Stock Only
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                    <input type="checkbox" wire:model="onSaleOnly" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    On Sale Only
                </label>
            </div>

            <button wire:click="applyAdvancedSearch"
                    class="w-full mt-5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold py-2.5 rounded-xl transition shadow-sm">
                Apply Filters
            </button>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════
         Live Results / History / Popular Dropdown
    ═══════════════════════════════════════════════════════════════════ --}}
    @if (! $showAdvanced)
    <div x-show="focused" style="display: none;"
         class="absolute top-full left-0 w-full mt-2 {{ $theme === 'ocean' ? 'glass-water' : ($theme === 'glass' ? 'gl-sdd cv-page' : 'bg-white border border-gray-100') }} {{ $theme === 'caravan' ? 'cv-page cv-solid' : '' }} rounded-2xl shadow-xl overflow-hidden z-50">

        @if (! empty($query))
            {{-- ── Live product results ──────────────────────────────────── --}}
            @if (count($results) > 0)
                <div class="flex flex-col">
                    @foreach ($results as $product)
                        <a href="{{ route('product.detail', $product->slug ?? $product->id) }}" class="p-3 {{ $theme === 'ocean' ? 'hover:bg-white/5 border-b border-white/10' : 'hover:bg-gray-50 border-b border-gray-50' }} last:border-0 flex items-center gap-3 transition-colors">
                            @if ($product->primary_image_url)
                                <img src="{{ $product->primary_image_url }}" class="w-10 h-10 rounded-lg object-cover border border-gray-100 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center shrink-0 border border-gray-100">
                                    <span class="text-xl">📦</span>
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }} truncate">{{ $product->name }}</p>
                                <p class="text-xs font-black text-primary-600 mt-0.5">৳{{ number_format($product->selling_price, 2) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
                <button wire:click="search" class="w-full p-3 bg-gray-50/50 hover:bg-gray-50 text-xs font-bold text-primary-600 text-center transition-colors">
                    View all results for "{{ $query }}" &rarr;
                </button>
            @else
                <div class="p-6 text-center text-sm {{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }}">
                    No products found for "<span class="font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $query }}</span>"
                </div>
            @endif
        @else
            {{-- ── Recent + Popular searches (shown when input is empty) ──── --}}
            <div class="p-4 space-y-4">
                @if (count($recentSearches) > 0)
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wide">Recent Searches</p>
                            <button wire:click="clearHistory" class="text-[11px] font-bold text-gray-400 hover:text-red-500 transition">Clear</button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($recentSearches as $term)
                                <button wire:click="searchTerm('{{ $term }}')"
                                        class="flex items-center gap-1.5 {{ $theme === 'ocean' ? 'bg-white/10 hover:bg-white/20 text-white' : 'bg-gray-50 hover:bg-gray-100 text-gray-700' }} text-xs font-medium px-3 py-1.5 rounded-full transition">
                                    <svg class="w-3 h-3 {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    {{ $term }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (count($popularSearches) > 0)
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wide mb-2">Popular Searches</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($popularSearches as $term)
                                <button wire:click="searchTerm('{{ $term }}')"
                                        class="flex items-center gap-1.5 bg-primary-50 hover:bg-primary-100 text-primary-700 text-xs font-bold px-3 py-1.5 rounded-full transition">
                                    🔥 {{ $term }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (count($recentSearches) === 0 && count($popularSearches) === 0)
                    <p class="text-center text-sm {{ $theme === 'ocean' ? 'text-white/40' : 'text-gray-400' }} py-4">Start typing to search products...</p>
                @endif
            </div>
        @endif
    </div>
    @endif
</div>

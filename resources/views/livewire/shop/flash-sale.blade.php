@php
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
    $cv    = $theme === 'caravan';
    $gl    = $theme === 'glass';
@endphp
<div id="cv-shop-top" class="ocean-page max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Hero banner --}}
    <div class="relative overflow-hidden bg-gradient-to-r from-primary-600 to-primary-500
                rounded-2xl p-6 sm:p-10 mb-8 flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="absolute inset-0 opacity-10 pointer-events-none"
             style="background-image: radial-gradient(circle, white 1px, transparent 1px); background-size: 20px 20px;"></div>

        <div class="text-white relative z-10">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                <span class="text-xs font-bold uppercase tracking-widest text-primary-100">Live Now</span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">⚡ Flash Sale</h1>
            <p class="text-red-100 text-sm mt-1 font-medium">Limited time deals — grab them before they're gone!</p>
        </div>

        {{-- Countdown --}}
        @if ($endsAt)
            <div class="relative z-10 text-center"
                 x-data="{
                     end: new Date('{{ \Carbon\Carbon::parse($endsAt)->toIso8601String() }}'),
                     days: '00', hours: '00', mins: '00', secs: '00',
                     init() {
                         const tick = () => {
                             const diff = this.end - new Date();
                             if (diff <= 0) { this.days = this.hours = this.mins = this.secs = '00'; return; }
                             this.days  = String(Math.floor(diff / 86400000)).padStart(2,'0');
                             this.hours = String(Math.floor((diff % 86400000) / 3600000)).padStart(2,'0');
                             this.mins  = String(Math.floor((diff % 3600000) / 60000)).padStart(2,'0');
                             this.secs  = String(Math.floor((diff % 60000) / 1000)).padStart(2,'0');
                         };
                         tick(); setInterval(tick, 1000);
                     }
                 }">
                <p class="text-xs font-bold text-primary-200 uppercase tracking-widest mb-2">Ends In</p>
                <div class="flex items-center gap-2">
                    @foreach ([['days','Days'],['hours','Hrs'],['mins','Min'],['secs','Sec']] as [$prop, $label])
                        <div class="bg-white/20 backdrop-blur-sm rounded-xl px-3 py-2 min-w-[52px] text-center border border-white/20">
                            <p class="text-2xl font-extrabold text-white leading-none" x-text="{{ $prop }}">00</p>
                            <p class="text-[9px] font-bold text-primary-200 uppercase tracking-widest mt-0.5">{{ $label }}</p>
                        </div>
                        @if (!$loop->last)
                            <span class="text-white font-bold text-lg">:</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Sort bar --}}
    <div class="flex items-center justify-between mb-6 gap-4">
        <p class="text-sm font-medium text-gray-500">
            <span class="font-bold text-gray-900">{{ $products->total() }}</span> deals available
        </p>
        <select wire:model.live="sort"
                class="text-sm border border-gray-200 rounded-xl px-3 py-2 bg-white
                       focus:outline-none focus:ring-2 focus:ring-primary-400 cursor-pointer">
            <option value="ending_soon">Ending Soon</option>
            <option value="price_low">Price: Low to High</option>
            <option value="price_high">Price: High to Low</option>
        </select>
    </div>

    {{-- Products --}}
    @if ($products->isNotEmpty())
        <div class="{{ $gl ? 'gl-grid' : ($cv ? 'cv-grid' : 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 sm:gap-5') }}">
            @foreach ($products as $product)
                @include('livewire.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
        @if ($cv)
            @include('livewire.shop.themes.caravan.pagination', ['paginator' => $products])
        @elseif ($gl)
            @include('livewire.shop.themes.glass.pagination', ['paginator' => $products])
        @else
            <div class="mt-10">
                {{ $products->links() }}
            </div>
        @endif
    @else
        <div class="bg-white rounded-2xl border border-gray-100 p-16 text-center">
            <div class="w-16 h-16 bg-primary-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-gray-800 mb-1">No active flash sales</h3>
            <p class="text-sm text-gray-400 mb-6">Check back soon for new deals!</p>
            <a href="{{ route('shop') }}"
               class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white
                      font-bold px-6 py-2.5 rounded-xl transition text-sm">
                Browse All Products
            </a>
        </div>
    @endif
</div>

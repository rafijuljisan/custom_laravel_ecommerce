@if (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    <button type="button" @click="quickCheckoutOpen = true" class="cv-qc" aria-label="Open quick checkout">
        <span class="cv-qc-top">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            {{ $count }} {{ $count === 1 ? 'Item' : 'Items' }}
        </span>
        <span class="cv-qc-total">৳{{ number_format($subtotal, 2) }}</span>
    </button>
@else
<button @click="quickCheckoutOpen = true"
        class="fixed right-0 top-1/2 -translate-y-1/2 z-40 rounded-l-xl sm:rounded-l-2xl shadow-lg shadow-primary-900/30 flex flex-col items-center transition-all hover:-translate-x-1 min-w-[52px] sm:min-w-[84px] overflow-hidden border-2 border-primary-600">
    <div class="flex flex-col items-center gap-0.5 sm:gap-1 w-full px-1.5 py-1.5 sm:px-4 sm:py-3 bg-primary-600 hover:bg-primary-700 text-white">
        <svg class="w-3.5 h-3.5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
        </svg>
        <span class="text-[10px] sm:text-xs font-bold whitespace-nowrap">{{ $count }} Items</span>
    </div>
    <span class="text-xs sm:text-sm font-normal whitespace-nowrap px-1.5 py-1.5 sm:px-4 sm:py-3 bg-white text-primary-700">৳{{ number_format($subtotal, 2) }}</span>
</button>
@endif

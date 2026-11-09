<div>
@if (\App\Models\Setting::get('store_theme', 'indigo') === 'glass')
    <button type="button" @click="quickCheckoutOpen = true" class="gl-qc" aria-label="Open quick checkout">
        <span class="gl-qc-top">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            {{ $count }} {{ $count === 1 ? 'Item' : 'Items' }}
        </span>
        <span class="gl-qc-total">৳{{ number_format($subtotal, 2) }}</span>
    </button>
@elseif (\App\Models\Setting::get('store_theme', 'indigo') === 'caravan')
    <button type="button" @click="quickCheckoutOpen = true" class="cv-qc" aria-label="Open quick checkout">
        <span class="cv-qc-top">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            {{ $count }} {{ $count === 1 ? 'Item' : 'Items' }}
        </span>
        <span class="cv-qc-total">৳{{ number_format($subtotal, 2) }}</span>
    </button>
@else
    <div class="fixed right-0 top-1/2 z-40 -translate-y-1/2">
        <button type="button" @click="quickCheckoutOpen = true" aria-label="Open quick checkout"
                class="flex w-max min-w-[56px] sm:min-w-[84px] flex-col items-stretch overflow-hidden rounded-l-xl sm:rounded-l-2xl border-2 border-r-0 border-primary-600 bg-white shadow-lg shadow-primary-900/30">
            <span class="flex flex-col items-center gap-1 bg-primary-600 px-2 py-2 text-white hover:bg-primary-700 sm:px-4 sm:py-3">
                <svg class="h-4 w-4 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                <span class="whitespace-nowrap text-[10px] font-bold leading-tight sm:text-xs">{{ $count }} {{ $count === 1 ? 'Item' : 'Items' }}</span>
            </span>
            <span class="block whitespace-nowrap bg-white px-2 py-1.5 text-center text-xs font-semibold leading-tight text-primary-700 sm:px-4 sm:py-2 sm:text-sm">৳{{ number_format($subtotal, 2) }}</span>
        </button>
    </div>
@endif
</div>

<button @click="quickCheckoutOpen = true"
        class="fixed right-0 top-1/2 -translate-y-1/2 z-40 bg-primary-600 hover:bg-primary-700 text-white rounded-l-2xl shadow-lg shadow-primary-900/30 flex flex-col items-center gap-1 px-4 py-4 transition-all hover:-translate-x-1 min-w-[84px]">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
    </svg>
    <span class="text-xs font-bold whitespace-nowrap">{{ $count }} Items</span>
    <div class="w-full border-t border-white/25 my-0.5"></div>
    <span class="text-xs font-extrabold whitespace-nowrap">৳{{ number_format($subtotal, 2) }}</span>
</button>

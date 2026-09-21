@if (! $product->track_stock)
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-blue-50 border border-blue-200 text-blue-600">
        <span class="w-1.5 h-1.5 rounded-full bg-blue-400 inline-block"></span>
        Not Tracked
    </span>
@elseif ($product->stock_quantity <= 0)
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-red-50 border border-red-200 text-red-600">
        <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>
        Out of Stock
    </span>
@elseif ($product->stock_quantity <= $product->low_stock_threshold)
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-amber-50 border border-amber-200 text-amber-600">
        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block animate-pulse"></span>
        Low — {{ $product->stock_quantity }} left
    </span>
@else
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-green-50 border border-green-200 text-green-700">
        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>
        {{ $product->stock_quantity }} in stock
    </span>
@endif

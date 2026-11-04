@php
    $summaryItems = $order->items;
    $firstItem    = $summaryItems->first();
    $moreItems    = $summaryItems->count() - 1;
    $fullList     = $summaryItems
        ->map(fn ($i) => $i->product_name . ($i->variant_name ? ' (' . $i->variant_name . ')' : '') . ' × ' . $i->quantity)
        ->implode("\n");
@endphp

@if ($firstItem)
    <div class="mt-1 flex items-center gap-1 max-w-[230px] text-[11px] text-gray-500" title="{{ $fullList }}">
        <span class="truncate">{{ $firstItem->product_name }}</span>
        <span class="shrink-0 font-semibold text-gray-600">×{{ $firstItem->quantity }}</span>
        @if ($moreItems > 0)
            <span class="shrink-0 px-1.5 py-0.5 rounded bg-gray-100 text-[10px] font-bold text-gray-600">+{{ $moreItems }} more</span>
        @endif
    </div>
@endif

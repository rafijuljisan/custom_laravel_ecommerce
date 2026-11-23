@if ($order->confirmed_at)
    <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded border border-teal-200 bg-teal-50 text-teal-700"
          title="Confirmed {{ $order->confirmed_at->format('d M Y, h:i A') }}{{ $order->confirmed_from ? ' (from ' . (\App\Models\Order::STATUS_META[$order->confirmed_from]['label'] ?? $order->confirmed_from) . ')' : '' }}">
        ✓ {{ $order->confirmedBy?->name ?? 'Unknown' }} · {{ $order->confirmed_at->diffForHumans(short: true) }}
    </span>
@endif

@php
    $tsRows = array_filter([
        'Campaign'            => $order->utm_campaign,
        'Ad set'              => $order->utm_term,
        'Ad'                  => $order->utm_content,
        'Campaign ID'         => $order->utm_id,
        'UTM source / medium' => collect([$order->utm_source, $order->utm_medium])->filter()->implode(' / '),
        'Referrer'            => $order->referrer_host,
    ], fn ($v) => $v !== null && $v !== '');

    $tsClicks = array_filter([
        'Facebook click ID' => $order->fbclid || $order->fbc,
        'TikTok click ID'   => (bool) $order->ttclid,
        'Google click ID'   => (bool) $order->gclid,
    ]);

    $showLastTouch = $order->last_touch_source && $order->last_touch_source !== $order->traffic_source;
@endphp

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-gray-500 text-[18px]">campaign</span>
            Order Source
        </h2>
        <x-admin.source-badge :source="$order->traffic_source" />
    </div>

    @if (empty($tsRows) && empty($tsClicks) && ! $showLastTouch)
        <p class="text-xs text-gray-400">
            @if ($order->traffic_source)
                No campaign details were recorded for this order.
            @else
                Source was not tracked for this order (placed before source tracking started).
            @endif
        </p>
    @endif

    @if (! empty($tsRows))
        <div class="space-y-1.5 text-xs">
            @foreach ($tsRows as $label => $value)
                <div class="flex justify-between gap-3">
                    <span class="text-gray-500 shrink-0">{{ $label }}</span>
                    <span class="font-semibold text-gray-800 text-right break-all">{{ $value }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($tsClicks))
        <div class="flex flex-wrap gap-1.5">
            @foreach ($tsClicks as $label => $present)
                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-gray-100 text-gray-600">✓ {{ $label }}</span>
            @endforeach
        </div>
    @endif

    @if ($showLastTouch)
        <div class="flex items-center justify-between gap-2 text-xs border-t border-gray-100 pt-2.5">
            <span class="text-gray-500">Last click before order</span>
            <x-admin.source-badge :source="$order->last_touch_source" />
        </div>
    @endif

    @if ($order->landing_url)
        <a href="{{ $order->landing_url }}" target="_blank" rel="noopener"
           class="block text-[11px] text-primary-600 hover:underline truncate" title="{{ $order->landing_url }}">
            Landing page: {{ $order->landing_url }}
        </a>
    @endif

    @can('orders.edit')
        <div class="border-t border-gray-100 pt-2.5">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Correct the source</label>
            <select wire:change="updateTrafficSource($event.target.value)"
                class="w-full text-xs font-semibold rounded-lg border border-gray-200 px-2 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                @unless ($order->traffic_source)
                    <option value="" selected disabled>Unknown</option>
                @endunless
                @foreach (\App\Services\TrafficSource::SOURCES as $key => $label)
                    <option value="{{ $key }}" @selected($order->traffic_source === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endcan
</div>

@can('orders.edit')
    @if ($match && $match['eligible'])
        @php $compact = $compact ?? false; @endphp

        @if ($match['ready'])
            <button type="button"
                wire:key="one-click-{{ $order->id }}-{{ $match['token'] }}"
                wire:click.stop="oneClickBook({{ $order->id }}, '{{ $match['token'] }}')"
                wire:loading.attr="disabled" wire:target="oneClickBook"
                class="{{ $compact ? 'mt-2 px-2.5 py-1.5 text-[11px] rounded-lg' : 'w-full px-4 py-3 text-sm rounded-xl' }} bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-left shadow-sm transition disabled:opacity-60">
                <span wire:loading.remove wire:target="oneClickBook({{ $order->id }}, '{{ $match['token'] }}')">
                    <span class="block">⚡ Book Steadfast</span>
                    <span class="block font-medium opacity-90">
                        {{ $match['district'] }} → {{ $match['thana'] }}
                        · COD ৳{{ number_format($order->payment_method === 'cod' ? (float) $order->total : 0, 0) }}
                    </span>
                </span>
                <span wire:loading wire:target="oneClickBook({{ $order->id }}, '{{ $match['token'] }}')">Booking…</span>
            </button>
        @else
            <p class="{{ $compact ? 'mt-1 text-[10px] max-w-[230px]' : 'text-xs rounded-xl bg-amber-50 border border-amber-200 px-3 py-2' }} text-amber-700 font-semibold">
                Manual booking needed: {{ $match['reason'] }}
            </p>
        @endif
    @endif
@endcan

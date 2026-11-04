@if (! empty($info))
    @if ($info['state'] === 'settled')
        @can('finance_settlements.view')
            <a href="{{ route('admin.finance.settlements', ['open' => $info['id']]) }}"
               class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 hover:underline"
               title="Open settlement {{ $info['number'] }}">{{ $info['number'] }} ↗</a>
        @else
            <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200"
                  title="Courier payout recorded">{{ $info['number'] }}</span>
        @endcan
    @elseif ($info['state'] === 'awaiting')
        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200"
              title="Delivered, no courier settlement yet">Awaiting payout</span>
    @elseif ($info['state'] === 'reversed')
        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 border border-gray-200"
              title="The settlement for this order was reversed">Settlement reversed</span>
    @endif
@endif

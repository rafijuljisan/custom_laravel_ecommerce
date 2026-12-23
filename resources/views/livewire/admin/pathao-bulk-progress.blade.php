<div>
    @if ($items->isNotEmpty())
        <div @if ($running) wire:poll.3s @endif class="bg-white border border-gray-200 rounded-2xl shadow-sm px-4 py-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-black text-gray-900">
                    Pathao bulk booking: {{ $done }} / {{ $items->count() }} processed, {{ $booked }} booked
                </p>
                <div class="flex items-center gap-3">
                    @if (! $running && $failed > 0)
                        <button type="button" wire:click="retryFailed" wire:loading.attr="disabled"
                            class="text-xs font-bold text-indigo-600 hover:underline">Retry {{ $failed }} failed</button>
                    @endif
                    @unless ($running)
                        <button type="button" wire:click="dismiss" class="text-xs font-bold text-gray-500 hover:underline">Dismiss</button>
                    @endunless
                </div>
            </div>

            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                <div class="h-full bg-indigo-600 transition-all" style="width: {{ round($done / $items->count() * 100) }}%"></div>
            </div>

            @if ($stalled)
                <p class="text-xs font-bold text-amber-700">Nothing has moved for 3 minutes. Check that the queue worker is running.</p>
            @endif

            @if ($problem->isNotEmpty())
                <ul class="max-h-40 overflow-y-auto space-y-1 text-xs">
                    @foreach ($problem as $item)
                        <li wire:key="pbi-{{ $item->id }}" class="{{ $item->status === 'failed' ? 'text-red-600' : 'text-gray-500' }}">
                            <a href="{{ route('admin.orders.show', $item->order_id) }}" class="font-mono font-bold hover:underline">#{{ $item->order_number }}</a>
                            — {{ $item->message }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>

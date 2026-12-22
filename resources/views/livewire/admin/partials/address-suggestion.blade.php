@php
    $aiStatus  = $order->address_ai_status;
    $aiData    = $order->address_ai_data ?? [];
    $aiEnabled = app(\App\Services\AddressAiService::class)->enabled();
    $aiPolling = $aiStatus === 'queued' && $order->address_ai_at?->gt(now()->subMinutes(5));
@endphp

@if ($order->shipping_address && ($aiStatus || ($aiEnabled && ! $order->courier)))
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3"
         @if ($aiPolling) wire:poll.5s @endif>
        <h2 class="text-sm font-black text-gray-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-gray-500 text-[18px]">auto_fix_high</span>
            AI Address
        </h2>

        @if ($aiStatus === 'queued')
            <p class="text-xs text-gray-500">
                {{ $aiPolling ? 'Preparing a suggestion…' : 'Still waiting. Check that the queue worker is running, then retry.' }}
            </p>
        @elseif ($aiStatus === 'ready')
            <div class="rounded-xl bg-gray-50 border border-gray-100 p-3 text-xs space-y-1">
                <p class="font-bold text-gray-400 uppercase text-[10px]">Original</p>
                <p class="text-gray-700 break-words">{{ $aiData['source'] ?? '' }}</p>
                <p class="text-gray-500">District: {{ ($aiData['source_city'] ?? '') ?: '—' }} · Thana: {{ ($aiData['source_postal'] ?? '') ?: '—' }}</p>
            </div>

            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs space-y-1">
                <p class="font-bold text-emerald-700 uppercase text-[10px]">Suggested</p>
                <p class="text-sm font-bold text-gray-900 break-words">{{ $aiData['address'] ?? '' }}</p>
                <p class="text-gray-700">District: {{ ($aiData['district'] ?? '') ?: '—' }} · Thana: {{ ($aiData['thana'] ?? '') ?: '—' }}</p>
            </div>

            @foreach ($aiData['warnings'] ?? [] as $warning)
                <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">⚠️ {{ $warning }}</p>
            @endforeach
        @elseif ($aiStatus === 'failed')
            <p class="text-xs text-red-600 break-words">Failed: {{ $aiData['error'] ?? 'Unknown error' }}</p>
        @elseif ($aiStatus)
            <p class="text-xs text-gray-500">Suggestion {{ $aiStatus }}.</p>
        @endif

        @can('orders.edit')
            <div class="flex gap-2">
                @if ($aiStatus === 'ready')
                    @unless ($order->courier)
                        <button type="button" wire:click="acceptAddressSuggestion" wire:loading.attr="disabled"
                                class="flex-1 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Accept</button>
                    @endunless
                    <button type="button" wire:click="rejectAddressSuggestion" wire:loading.attr="disabled"
                            class="flex-1 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold">Reject</button>
                @endif

                @if ($aiEnabled && ! $order->courier && ! $aiPolling)
                    <button type="button" wire:click="retryAddressSuggestion" wire:loading.attr="disabled"
                            class="flex-1 py-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-bold">
                        {{ $aiStatus ? 'Retry' : 'Fix with AI' }}
                    </button>
                @endif
            </div>
        @endcan
    </div>
@endif

<div class="space-y-3">
    <div class="flex flex-wrap gap-2">
        <input type="text" wire:model.live.debounce.300ms="search" wire:keydown.enter.prevent="$refresh" placeholder="Search phone or message" class="flex-1 min-w-[180px] rounded-xl border border-gray-200 px-3 py-2 text-sm">
        <select wire:model.live="status" class="rounded-xl border border-gray-200 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (array_keys(\App\Models\SmsLog::RANK) as $value)
                <option value="{{ $value }}">{{ ucfirst($value) }}</option>
            @endforeach
        </select>
        <button type="button" wire:click="$refresh" class="px-3 py-2 border border-gray-300 rounded-xl text-sm">Refresh</button>
    </div>

    @if ($notice) <p class="text-xs font-bold text-gray-700">{{ $notice }}</p> @endif

    <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden">
        @forelse ($logs as $log)
            <div wire:key="sms-{{ $log->id }}" class="px-4 py-3 space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-bold text-gray-800">
                        {{ $log->phone }}
                        @if ($log->order) <a href="{{ route('admin.orders.show', $log->order_id) }}" class="text-primary-600 ml-2">{{ $log->order->order_number }}</a> @endif
                    </p>
                    <span class="text-xs font-bold px-2 py-0.5 rounded {{ match ($log->status) { 'delivered' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'sent' => 'bg-blue-100 text-blue-800', default => 'bg-amber-100 text-amber-800' } }}">{{ ucfirst($log->status) }}</span>
                </div>
                <p class="text-sm text-gray-600 break-words">{{ $log->message }}</p>
                @if ($log->error) <p class="text-xs text-red-600">{{ $log->error }}</p> @endif
                <div class="flex flex-wrap items-center gap-3 text-xs text-gray-400">
                    <span>{{ ucfirst(str_replace('_', ' ', $log->type)) }}, {{ $log->created_at->format('d M Y, h:i A') }}</span>
                    @if ($log->gateway_id && ! in_array($log->status, ['delivered', 'failed'], true))
                        <button type="button" wire:click="checkStatus({{ $log->id }})" class="font-bold text-primary-600">Check status</button>
                    @endif
                    @if ($log->canResend())
                        <button type="button" wire:click="resend({{ $log->id }})" wire:loading.attr="disabled" wire:confirm="Send this SMS again?" class="font-bold text-red-600">Resend</button>
                    @elseif ($log->resent_at)
                        <span>Resent</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-gray-500">No messages found.</p>
        @endforelse
    </div>

    @if ($logs->hasPages()) {{ $logs->links('livewire.admin.partials.pagination') }} @endif
</div>

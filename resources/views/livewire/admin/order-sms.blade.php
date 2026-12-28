<div>
    @if ($order)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/50" wire:click="close"></div>
            <div class="relative bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-5 space-y-3 shadow-2xl">
                <h2 class="text-base font-black text-gray-900">Send SMS for {{ $order->order_number }}</h2>
                <p class="text-xs text-gray-500">{{ $order->customer_name }}, {{ $order->customer_phone }}</p>

                <select wire:model.live="template" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm">
                    <option value="custom">Write my own message</option>
                    @foreach (\App\Models\Order::STATUS_META as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }}{{ $order->status === $key ? ' (current)' : '' }}</option>
                    @endforeach
                </select>

                <textarea wire:model="message" rows="5" maxlength="500" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm"></textarea>
                @error('message') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror
                @if ($notice) <p class="text-xs font-bold {{ $sent ? 'text-emerald-600' : 'text-red-600' }}">{{ $notice }}</p> @endif

                <div class="flex gap-2">
                    <button type="button" wire:click="close" class="px-4 py-3 bg-gray-100 rounded-xl text-sm font-bold text-gray-600">Close</button>
                    <button type="button" wire:click="send" wire:loading.attr="disabled" @disabled($sent) class="flex-1 py-3 bg-primary-600 text-white rounded-xl text-sm font-bold disabled:opacity-50">Send SMS</button>
                </div>
            </div>
        </div>
    @endif
</div>

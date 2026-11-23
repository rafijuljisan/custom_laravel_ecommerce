@props(['count' => 1, 'flagFraud' => false])

{{-- Shared cancel-reason popup. Used inside Livewire components that expose:
     $cancelReason (property), confirmCancel() and closeCancelModal() (methods). --}}
<div class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center"
     x-data x-init="$nextTick(() => $refs.reason && $refs.reason.focus())">
    <div class="absolute inset-0 bg-gray-900/50" wire:click="closeCancelModal"></div>

    <div class="relative bg-white w-full sm:max-w-md rounded-sm border border-gray-300 shadow-lg overflow-hidden flex flex-col">
        <div class="px-3 py-2.5 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-gray-900">
                    {{ $count > 1 ? "Cancel {$count} orders" : 'Cancel order' }}
                </h2>
                <p class="text-xs text-gray-500">
                    Write a short reason. It will be shown with the order status.
                </p>
            </div>
            <button type="button" wire:click="closeCancelModal" class="text-gray-400 hover:text-gray-900 hover:bg-gray-200 p-1 rounded-sm transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-3 space-y-2">
            @if ($flagFraud)
                <div class="bg-rose-50 border border-rose-200 border-l-4 border-l-rose-500 rounded-sm px-3 py-2 text-xs font-semibold text-rose-700">
                    This will also flag the order as fraud and blacklist the customer's phone number. It cannot be undone.
                </div>
            @endif

            <div>
                <label class="block text-[10px] font-semibold text-gray-500 uppercase tracking-wide mb-1">Cancel reason</label>
                <textarea x-ref="reason" wire:model="cancelReason" rows="2" maxlength="255"
                    placeholder="e.g. Customer asked to cancel, wrong number, out of stock…"
                    class="w-full px-2.5 py-1.5 text-sm border border-gray-300 rounded-sm resize-none focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500"></textarea>
                @error('cancelReason') <p class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="px-3 py-2.5 border-t border-gray-200 flex gap-2">
            <button type="button" wire:click="closeCancelModal"
                class="px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-sm transition-colors">
                Back
            </button>
            <button type="button" wire:click="confirmCancel"
                wire:loading.attr="disabled" wire:target="confirmCancel"
                class="flex-1 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-sm transition-colors">
                <span wire:loading.remove wire:target="confirmCancel">Confirm Cancel</span>
                <span wire:loading wire:target="confirmCancel">Cancelling…</span>
            </button>
        </div>
    </div>
</div>

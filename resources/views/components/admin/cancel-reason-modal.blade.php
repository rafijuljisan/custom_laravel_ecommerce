@props(['count' => 1, 'flagFraud' => false])

{{-- Shared cancel-reason popup. Used inside Livewire components that expose:
     $cancelReason (property), confirmCancel() and closeCancelModal() (methods). --}}
<div class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center"
     x-data x-init="$nextTick(() => $refs.reason && $refs.reason.focus())">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeCancelModal"></div>

    <div class="relative bg-white w-full sm:max-w-md sm:rounded-3xl rounded-t-3xl shadow-2xl overflow-hidden flex flex-col">
        <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between">
            <div class="min-w-0">
                <h2 class="text-base font-black text-gray-900">
                    {{ $count > 1 ? "Cancel {$count} orders" : 'Cancel order' }}
                </h2>
                <p class="text-xs text-gray-500 font-medium">
                    Write a short reason. It will be shown with the order status.
                </p>
            </div>
            <button type="button" wire:click="closeCancelModal" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 space-y-3">
            @if ($flagFraud)
                <div class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-3 text-xs font-semibold text-rose-700">
                    This will also flag the order as fraud and blacklist the customer's phone number. It cannot be undone.
                </div>
            @endif

            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Cancel reason</label>
                <textarea x-ref="reason" wire:model="cancelReason" rows="2" maxlength="255"
                    placeholder="e.g. Customer asked to cancel, wrong number, out of stock…"
                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                @error('cancelReason') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="px-5 py-3.5 border-t border-gray-100 flex gap-2">
            <button type="button" wire:click="closeCancelModal"
                class="px-4 py-3 text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">
                Back
            </button>
            <button type="button" wire:click="confirmCancel"
                wire:loading.attr="disabled" wire:target="confirmCancel"
                class="flex-1 py-3 text-sm font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition shadow-sm">
                <span wire:loading.remove wire:target="confirmCancel">Confirm Cancel</span>
                <span wire:loading wire:target="confirmCancel">Cancelling…</span>
            </button>
        </div>
    </div>
</div>

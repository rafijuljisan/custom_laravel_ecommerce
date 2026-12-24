@can('orders.edit')
    @php
        $ruleNote  = $order->productCourierNote();
        $finalNote = $order->courierNote($courierNoteDraft);
    @endphp

    <div wire:key="courier-note-box-{{ $order->id }}" class="space-y-2 bg-amber-50/60 border border-amber-100 rounded-xl p-3.5">
        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">Courier Note</label>

        <textarea wire:model="courierNoteDraft" rows="2" maxlength="500" placeholder="e.g. Call before delivery"
            class="w-full text-xs rounded-lg border border-gray-200 px-3 py-2 bg-white resize-none focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>

        @error('courierNoteDraft') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

        @if ($ruleNote !== '')
            <p class="text-[11px] text-gray-600 break-words"><span class="font-bold">Added from product rules:</span> {{ $ruleNote }}</p>
        @endif

        @if (mb_strlen($finalNote) > 200)
            <p class="text-[11px] font-semibold text-amber-700">
                The full note is {{ mb_strlen($finalNote) }} characters. Pathao receives only the first 200.
            </p>
        @endif

        <button type="button" wire:click="saveCourierNote" wire:loading.attr="disabled" wire:target="saveCourierNote"
            class="px-3 py-1.5 text-xs font-bold text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg disabled:opacity-60">
            Save Note
        </button>
    </div>
@endcan

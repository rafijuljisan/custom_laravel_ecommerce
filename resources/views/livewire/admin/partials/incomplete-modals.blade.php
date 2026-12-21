@if ($cartEditingId)
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
        <div class="absolute inset-0 bg-black/50" wire:click="closeCartEditor"></div>
        <div class="relative bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col">
            <h2 class="px-5 py-4 text-base font-black border-b border-gray-100">Edit Cart</h2>

            <div class="p-5 space-y-3 overflow-y-auto">
                @foreach ($errors->all() as $error)
                    <p class="text-xs font-bold text-red-600">{{ $error }}</p>
                @endforeach

                @foreach ($cartLines as $i => $line)
                    <div wire:key="cart-line-{{ $line['key'] }}" class="rounded-xl bg-gray-50 border border-gray-100 p-3">
                        <div class="flex justify-between gap-2">
                            <p class="text-sm font-bold">{{ $line['name'] }} @if ($line['variant']) ({{ $line['variant'] }}) @endif</p>
                            <button type="button" wire:click="removeCartLine({{ $i }})" class="text-xs font-bold text-red-600">Remove</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase">Unit price
                                <input type="number" step="0.01" min="0" wire:model.blur="cartLines.{{ $i }}.price" class="w-full mt-1 rounded-lg border-gray-200 text-sm">
                            </label>
                            <label class="text-[10px] font-bold text-gray-400 uppercase">Quantity
                                <input type="number" min="1" max="100" wire:model.blur="cartLines.{{ $i }}.quantity" class="w-full mt-1 rounded-lg border-gray-200 text-sm">
                            </label>
                        </div>
                    </div>
                @endforeach

                <div class="flex gap-2">
                    <select wire:model="cart_add_product_id" class="flex-1 min-w-0 rounded-xl border-gray-200 text-sm">
                        <option value="">Add a product…</option>
                        @foreach ($cartProducts as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="addCartProduct" class="px-4 text-xs font-bold text-primary-700 bg-primary-50 rounded-xl">+ Add</button>
                </div>

                <p class="text-sm font-black text-right">
                    Subtotal ৳{{ number_format(collect($cartLines)->sum(fn ($l) => (float) $l['price'] * (int) $l['quantity']), 2) }}
                </p>
            </div>

            <div class="flex gap-2 px-5 py-3.5 border-t border-gray-100">
                <button type="button" wire:click="closeCartEditor" class="px-4 py-3 text-sm font-bold bg-gray-100 rounded-xl">Cancel</button>
                <button type="button" wire:click="saveCart" wire:loading.attr="disabled" class="flex-1 py-3 text-sm font-bold text-white bg-primary-600 rounded-xl disabled:opacity-60">Save Cart</button>
            </div>
        </div>
    </div>
@endif

@if ($staffNoteId)
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
        <div class="absolute inset-0 bg-black/50" wire:click="closeStaffNote"></div>
        <div class="relative bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl shadow-2xl p-5 space-y-3">
            <h2 class="text-base font-black">Staff Note</h2>
            <textarea wire:model="staffNoteText" rows="4" maxlength="1000" class="w-full rounded-xl border-gray-200 text-sm"
                placeholder="e.g. Wants the 3x combo, call after 6 PM"></textarea>
            @error('staffNoteText') <p class="text-xs font-bold text-red-600">{{ $message }}</p> @enderror
            <div class="flex gap-2">
                <button type="button" wire:click="closeStaffNote" class="px-4 py-3 text-sm font-bold bg-gray-100 rounded-xl">Cancel</button>
                <button type="button" wire:click="saveStaffNote" wire:loading.attr="disabled" class="flex-1 py-3 text-sm font-bold text-white bg-primary-600 rounded-xl">Save Note</button>
            </div>
        </div>
    </div>
@endif

@if ($showCourierNoteModal)
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
        <div class="absolute inset-0 bg-black/50" wire:click="closeCourierNoteModal"></div>

        <div class="relative bg-white w-full sm:max-w-lg sm:rounded-3xl rounded-t-3xl shadow-2xl max-h-[90vh] flex flex-col">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-base font-black text-gray-900">Courier Note</h2>
                <button type="button" wire:click="closeCourierNoteModal" class="text-gray-400 hover:text-gray-900" aria-label="Close">✕</button>
            </div>

            <div class="flex gap-2 px-5 pt-3">
                <button type="button" wire:click="$set('courierNoteTab', 'orders')" @disabled(empty($selectedOrders))
                    class="px-3 py-1.5 text-xs font-bold rounded-lg disabled:opacity-40 {{ $courierNoteTab === 'orders' ? 'bg-slate-800 text-white' : 'bg-gray-100 text-gray-600' }}">
                    Selected orders ({{ count($selectedOrders) }})
                </button>
                <button type="button" wire:click="$set('courierNoteTab', 'rules')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg {{ $courierNoteTab === 'rules' ? 'bg-slate-800 text-white' : 'bg-gray-100 text-gray-600' }}">
                    Product rules
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-3">
                @if ($courierNoteTab === 'orders')
                    <textarea wire:model="bulkNoteText" rows="3" maxlength="200" placeholder="Note for all selected parcels"
                        class="w-full text-sm rounded-xl border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                    @error('bulkNoteText') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

                    <p class="text-[11px] text-gray-400">Added after any existing note. Booked, shipped and closed orders are skipped.</p>

                    <button type="button" wire:click="applyBulkCourierNote" wire:loading.attr="disabled" wire:target="applyBulkCourierNote"
                        class="w-full py-3 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl disabled:opacity-60">
                        Add to selected orders
                    </button>
                @else
                    <input type="text" wire:model.live.debounce.300ms="ruleProductSearch" placeholder="Search product…"
                        class="w-full text-sm rounded-xl border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary-500">

                    @if (! empty($selectedOrders))
                        <button type="button" wire:click="selectRuleProductsFromOrders" class="text-xs font-bold text-primary-600 hover:underline">
                            Select products from ticked orders
                        </button>
                    @endif

                    <div class="max-h-40 overflow-y-auto rounded-xl border border-gray-200 divide-y divide-gray-100">
                        @forelse ($this->ruleProductOptions as $product)
                            <label wire:key="rule-product-{{ $product->id }}" class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" wire:model="ruleProductIds" value="{{ $product->id }}" class="w-4 h-4 rounded border-gray-300">
                                <span class="text-sm text-gray-700">{{ $product->name }}</span>
                            </label>
                        @empty
                            <p class="px-3 py-3 text-xs text-gray-400">No products found.</p>
                        @endforelse
                    </div>
                    @error('ruleProductIds') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

                    <textarea wire:model="ruleNoteText" rows="2" maxlength="200" placeholder="e.g. Fragile, handle with care"
                        class="w-full text-sm rounded-xl border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                    @error('ruleNoteText') <p class="text-red-500 text-xs font-bold">{{ $message }}</p> @enderror

                    <button type="button" wire:click="saveProductCourierNote" wire:loading.attr="disabled" wire:target="saveProductCourierNote"
                        class="w-full py-3 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl disabled:opacity-60">
                        Save rule
                    </button>

                    @foreach ($this->productCourierRules as $rule)
                        <div wire:key="courier-rule-{{ $rule->id }}" class="flex items-start justify-between gap-3 bg-gray-50 rounded-xl px-3 py-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-800">{{ $rule->name }}</p>
                                <p class="text-xs text-gray-500 break-words">{{ $rule->courier_note }}</p>
                            </div>
                            <button type="button" wire:click="removeProductCourierNote({{ $rule->id }})"
                                wire:confirm="Remove this courier note rule?" class="text-xs font-bold text-red-600 shrink-0">
                                Remove
                            </button>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endif

<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Inventory</h1>
        <p class="text-sm text-gray-500 mt-1">
            Stock on hand and average cost, calculated from purchases. Sales will deduct from here once order costing is switched on.
        </p>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Search product</label>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Product name"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Show</label>
                <select wire:model.live="filter"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All products</option>
                    <option value="negative">Negative stock (sold before purchase)</option>
                    <option value="no_cost">No cost known yet</option>
                    <option value="bundles">Bundles</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">On Hand</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Storefront</th>
                        @if ($canCost)
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Avg Cost</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Value</th>
                        @endif
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($rows as $row)
                        @php $p = $row['product']; @endphp
                        <tr wire:key="inv-{{ $p->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-3">
                                <p class="text-sm font-bold text-gray-900">{{ \Illuminate\Support\Str::limit($p->name, 60) }}</p>
                                @if ($row['is_bundle'])
                                    <p class="text-[11px] text-primary-600 font-semibold mt-0.5">Bundle: {{ implode(' + ', $row['parts']) }}</p>
                                @elseif (! $row['has_cost'])
                                    <p class="text-[11px] text-amber-600 font-semibold mt-0.5">No cost known yet</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm font-black text-right {{ $row['qty'] < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                {{ number_format($row['qty']) }}
                                @if ($row['is_bundle'])
                                    <p class="text-[10px] font-medium text-gray-400">can be made</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-right {{ $row['mismatch'] ? 'text-amber-600 font-bold' : 'text-gray-500' }}">
                                {{ number_format($row['storefront']) }}
                                @if ($row['mismatch'])
                                    <p class="text-[10px]">differs from ledger</p>
                                @endif
                            </td>
                            @if ($canCost)
                                <td class="px-6 py-3 text-sm text-right text-gray-700">
                                    @if ($row['avg'] > 0)
                                        {{ $symbol }}{{ number_format($row['avg'], 2) }}
                                    @elseif (! $row['is_bundle'] && $row['fallback'] > 0)
                                        <span class="text-gray-400">~{{ $symbol }}{{ number_format($row['fallback'], 2) }} est.</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm font-semibold text-right text-gray-700">
                                    {{ $row['value'] !== null ? $symbol . number_format($row['value'], 2) : '—' }}
                                </td>
                            @endif
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('admin.finance.movements', ['product' => $p->id]) }}"
                                   class="text-xs font-bold text-gray-500 hover:text-primary-600 mr-3">History</a>

                                @if ($row['is_bundle'])
                                    @can('finance_inventory.manage_bundles')
                                        <button type="button" wire:click="openBundle({{ $p->id }})"
                                                class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit bundle</button>
                                        <button type="button" wire:click="removeBundle({{ $p->id }})"
                                                wire:confirm="Turn this back into a normal product?"
                                                class="text-xs font-bold text-red-500 hover:text-red-700">Remove</button>
                                    @endcan
                                @else
                                    @can('finance_inventory.adjust')
                                        @if (! \App\Models\Finance\InventoryMovement::where('product_id', $p->id)->exists())
                                            <button type="button" wire:click="openOpening({{ $p->id }})"
                                                    class="text-xs font-bold text-emerald-600 hover:text-emerald-800 mr-3">Opening stock</button>
                                        @endif
                                        <button type="button" wire:click="openAdjust({{ $p->id }})"
                                                class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Adjust</button>
                                        @if ($canCost)
                                            <button type="button" wire:click="openFallback({{ $p->id }})"
                                                    class="text-xs font-bold text-gray-500 hover:text-gray-700 mr-3">Est. cost</button>
                                        @endif
                                    @endcan
                                    @can('finance_inventory.manage_bundles')
                                        <button type="button" wire:click="openBundle({{ $p->id }})"
                                                class="text-xs font-bold text-gray-500 hover:text-gray-700">Make bundle</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canCost ? 6 : 4 }}" class="px-6 py-12 text-center text-sm text-gray-400">No products match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $products->links() }}</div>
        @endif
    </div>

    {{-- Opening stock modal --}}
    @if ($modal === 'opening' && $active)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Opening stock</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">{{ $active->name }}. Stock you already own. Nothing is paid or posted to your accounts.</p>

                @error('modal') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Quantity</label>
                        <input type="number" min="1" wire:model="o_qty"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('o_qty') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Cost per unit ({{ $symbol }})</label>
                        <input type="number" step="0.01" min="0" wire:model="o_cost"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('o_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">As of</label>
                        <input type="date" wire:model="o_date" max="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('o_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="closeModal" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveOpening" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Adjust modal --}}
    @if ($modal === 'adjust' && $active)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Adjust stock</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $active->name }}. On hand: <b>{{ number_format((int) ($activeInv?->qty_on_hand ?? 0)) }}</b>.
                    Losses are booked as an expense, gains as a cost credit, at average cost.
                </p>

                @error('modal') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Quantity change</label>
                        <input type="number" wire:model="a_delta" placeholder="-3 or 5"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('a_delta') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                        <select wire:model="a_reason" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach ($reasons as $key => $reason)
                                <option value="{{ $key }}">{{ $reason['label'] }}</option>
                            @endforeach
                        </select>
                        @error('a_reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Unit cost (only if adding stock)</label>
                        <input type="number" step="0.01" min="0" wire:model="a_cost"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('a_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                        <input type="date" wire:model="a_date" max="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('a_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Note</label>
                        <input type="text" wire:model="a_note"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('a_note') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="closeModal" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveAdjust" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Apply Adjustment</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Fallback cost modal --}}
    @if ($modal === 'fallback' && $active)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Estimated cost</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $active->name }}. Used only while this product has no purchase cost yet, for example when you sell before buying.
                    The real cost replaces it once the purchase is recorded.
                </p>

                @error('modal') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1">Cost per unit ({{ $symbol }})</label>
                <input type="number" step="0.01" min="0" wire:model="f_cost"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('f_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="closeModal" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveFallback" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Bundle modal --}}
    @if ($modal === 'bundle' && $active)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg p-6">
                <h3 class="text-base font-bold text-gray-900">Bundle components</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $active->name }}. Selling one of this bundle uses the items below. Stock and cost come from them.
                </p>

                @error('modal') <div class="mb-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <div class="space-y-3">
                    @foreach ($bundleLines as $i => $line)
                        <div wire:key="bundle-line-{{ $i }}" class="grid grid-cols-12 gap-3 items-start">
                            <div class="col-span-8">
                                <select wire:model="bundleLines.{{ $i }}.product_id"
                                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">Select product</option>
                                    @foreach ($bundleOptions as $option)
                                        <option value="{{ $option->id }}">{{ \Illuminate\Support\Str::limit($option->name, 50) }}</option>
                                    @endforeach
                                </select>
                                @error('bundleLines.' . $i . '.product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-3">
                                <input type="number" min="1" wire:model="bundleLines.{{ $i }}.quantity"
                                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                @error('bundleLines.' . $i . '.quantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-1 pt-2 text-right">
                                <button type="button" wire:click="removeBundleLine({{ $i }})" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @error('bundleLines') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror

                <button type="button" wire:click="addBundleLine" class="mt-3 text-xs font-bold text-primary-600 hover:text-primary-800">+ Add component</button>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="closeModal" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveBundle" wire:loading.attr="disabled" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save Bundle</button>
                </div>
            </div>
        </div>
    @endif
</div>

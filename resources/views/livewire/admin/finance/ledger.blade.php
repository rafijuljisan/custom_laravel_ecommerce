<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Ledger</h1>
            <p class="text-sm text-gray-500 mt-1">Every money movement, permanently recorded. Mistakes are fixed by reversal or adjustment, never by editing.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" wire:click="exportCsv" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">Export CSV</button>
            @can('finance_ledger.adjust')
                <button type="button" wire:click="openAdjust"
                        class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Post Adjustment
                </button>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Adjustment form --}}
    @if ($showAdjust)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-1">Post Adjustment</h2>
            <p class="text-xs text-gray-400 mb-5">Use this to correct balances or book something that has no dedicated screen yet. It is permanent, so describe the reason clearly.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="adj_date"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('adj_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Direction</label>
                    <select wire:model="adj_direction"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="in">In (money added)</option>
                        <option value="out">Out (money removed)</option>
                    </select>
                    @error('adj_direction') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="adj_amount"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('adj_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Account</label>
                    <select wire:model="adj_account_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">No account</option>
                        @foreach ($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('adj_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Profit Impact</label>
                    <select wire:model.live="adj_pl_class"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="none">None (account balance only)</option>
                        <option value="revenue">Revenue</option>
                        <option value="cogs">Cost of goods sold</option>
                        <option value="expense">Expense</option>
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Revenue: "In" raises it. Costs: "Out" raises them.</p>
                    @error('adj_pl_class') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @if (in_array($adj_pl_class, ['expense', 'cogs'], true))
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Category</label>
                        <select wire:model="adj_category_id"
                                class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">No category</option>
                            @foreach ($categoryOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('adj_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Expense Type</label>
                        <select wire:model="adj_expense_type"
                                class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Not specified</option>
                            @foreach (config('finance.expense_types') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('adj_expense_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reason / Description</label>
                    <textarea wire:model="adj_description" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('adj_description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="saveAdjustment" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Post Adjustment
                </button>
                <button type="button" wire:click="cancelAdjust"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="dateFrom"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="dateTo"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Account</label>
                <select wire:model.live="accountId"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All accounts</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}{{ $account->is_active ? '' : ' (archived)' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Type</label>
                <select wire:model.live="entryType"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All types</option>
                    @foreach (config('finance.entry_types') as $key => $def)
                        <option value="{{ $key }}">{{ $def['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Direction</label>
                <select wire:model.live="direction"
                        class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">In &amp; out</option>
                    <option value="in">In</option>
                    <option value="out">Out</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Search</label>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Description"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-gray-50">
            <div class="flex items-center gap-5 text-xs text-gray-500">
                <span>In: <b class="text-emerald-600">{{ $symbol }}{{ number_format($totalIn, 2) }}</b></span>
                <span>Out: <b class="text-red-600">{{ $symbol }}{{ number_format($totalOut, 2) }}</b></span>
                <span>Net: <b class="{{ ($totalIn - $totalOut) < 0 ? 'text-red-600' : 'text-gray-800' }}">{{ $symbol }}{{ number_format($totalIn - $totalOut, 2) }}</b></span>
                <span class="text-gray-400">(reversals included)</span>
            </div>
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($entries as $entry)
                        <tr wire:key="entry-{{ $entry->id }}" class="hover:bg-gray-50/60 transition-colors {{ $entry->reversedBy ? 'opacity-60' : '' }}">
                            <td class="px-6 py-3 text-xs font-medium text-gray-500 whitespace-nowrap">
                                {{ $entry->entry_date->format('M j, Y') }}
                                <p class="text-[10px] text-gray-300">#{{ $entry->id }}</p>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-sm font-semibold text-gray-700">{{ $entry->entry_type_label }}</p>
                                @if ($entry->pl_class !== 'none')
                                    <p class="text-[10px] uppercase tracking-wider text-gray-400">{{ $entry->pl_class }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-600">{{ $entry->account?->name ?? '—' }}</td>
                            <td class="px-6 py-3">
                                <p class="text-xs text-gray-600">{{ \Illuminate\Support\Str::limit($entry->description, 90) ?: '—' }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    @if ($entry->category)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-gray-500">{{ $entry->category->name }}</span>
                                    @endif
                                    @if ($entry->expense_type)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-gray-500">{{ config('finance.expense_types.' . $entry->expense_type, $entry->expense_type) }}</span>
                                    @endif
                                    @if ($entry->isReversal())
                                        <span class="px-2 py-0.5 rounded-md bg-gray-200 text-[10px] font-bold text-gray-600">Reversal of #{{ $entry->reverses_entry_id }}</span>
                                    @elseif ($entry->reversedBy)
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-[10px] font-bold text-amber-700">Reversed by #{{ $entry->reversedBy->id }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-3 text-sm font-black text-right whitespace-nowrap {{ $entry->direction === 'in' ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $entry->direction === 'in' ? '+' : '−' }}{{ $symbol }}{{ number_format((float) $entry->amount, 2) }}
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @can('finance_ledger.reverse')
                                    @if (! $entry->isReversal() && ! $entry->reversedBy && $entry->entry_type !== 'opening_balance' && ! in_array($entry->reference_type, ['expense', 'finance_transfer', 'purchase_payment', 'courier_settlement', 'inventory_movement', 'order_return'], true))
                                        <button type="button" wire:click="startReverse({{ $entry->id }})"
                                                class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">No entries match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $entries->links() }}</div>
        @endif
    </div>

    {{-- Reverse modal --}}
    @if ($reversingEntry)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse entry #{{ $reversingEntry->id }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $reversingEntry->entry_type_label }} of
                    <b>{{ $symbol }}{{ number_format((float) $reversingEntry->amount, 2) }}</b>
                    ({{ $reversingEntry->direction === 'in' ? 'in' : 'out' }})
                    dated {{ $reversingEntry->entry_date->format('M j, Y') }}.
                    A mirror entry is posted, and the original stays visible.
                </p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="reverseDate"
                       class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('reverseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="reverseReason" rows="3"
                          class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reverseReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReverse"
                            class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="confirmReverse" wire:loading.attr="disabled"
                            class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse Entry</button>
                </div>
            </div>
        </div>
    @endif
</div>

<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Product Investments</h1>
        <p class="text-sm text-gray-500 mt-1">Capital in and out of a product, its ownership split, and how its profit is shared — all versioned, all editable.</p>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <label class="block text-xs font-bold text-gray-600 mb-1">Product</label>
        <select wire:model.live="productId" class="w-full sm:w-96 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            <option value="">Select a product</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}">{{ \Illuminate\Support\Str::limit($product->name, 60) }}</option>
            @endforeach
        </select>
    </div>

    @if ($productId)
        {{-- Current ownership --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-gray-900">Ownership Split</h2>
                @can('finance_investments.manage')
                    <div class="flex gap-2">
                        <button type="button" wire:click="recomputeOwnership" class="px-3 py-2 bg-white border border-gray-200 text-gray-700 text-xs font-bold rounded-xl hover:bg-gray-50 transition">Recalculate from Capital</button>
                        <button type="button" wire:click="startOwnership" class="px-3 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold rounded-xl transition">Set Manually</button>
                    </div>
                @endcan
            </div>

            @if ($ownership)
                <div class="flex flex-wrap gap-4">
                    @foreach ($ownership->allocations as $a)
                        <div class="px-4 py-3 rounded-2xl bg-gray-50 min-w-[140px]">
                            <p class="text-xs font-semibold text-gray-500">{{ $a->investor?->name ?? 'Company' }}</p>
                            <p class="text-xl font-black text-gray-900">{{ number_format((float) $a->percentage, 2) }}%</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-gray-400 mt-3">Since {{ $ownership->effective_from->format('M j, Y') }} · {{ ucfirst($ownership->source) }}</p>
            @else
                <p class="text-sm text-amber-600 font-semibold">No ownership split set for this product yet.</p>
            @endif
        </div>

        {{-- Capital transactions --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Capital Transactions</h2>
                    <div class="flex flex-wrap gap-3 mt-1 text-xs text-gray-500">
                        @forelse ($balances as $contributorId => $amount)
                            <span>{{ $contributorId ? ($investors->firstWhere('id', $contributorId)?->name ?? 'Investor #' . $contributorId) : 'Company' }}: <b>{{ $symbol }}{{ number_format($amount, 2) }}</b></span>
                        @empty
                            <span class="text-gray-400">No capital recorded yet.</span>
                        @endforelse
                    </div>
                </div>
                @can('finance_investments.manage')
                    <button type="button" wire:click="startTxn" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Record Transaction</button>
                @endcan
            </div>

            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Contributor</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($transactions as $txn)
                        <tr wire:key="txn-{{ $txn->id }}" class="{{ $txn->isPosted() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3 text-xs text-gray-500 whitespace-nowrap">{{ $txn->transaction_date->format('M j, Y') }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ $txn->investor?->name ?? 'Company' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ ucfirst($txn->type) }}{{ $txn->withdrawal_reason ? ' (' . str_replace('_', ' ', $txn->withdrawal_reason) . ')' : '' }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right {{ $txn->type === 'investment' ? 'text-emerald-600' : 'text-red-600' }}">{{ $symbol }}{{ number_format((float) $txn->amount, 2) }}</td>
                            <td class="px-6 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $txn->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $txn->status }}</span></td>
                            <td class="px-6 py-3 text-right">
                                @can('finance_investments.manage')
                                    @if ($txn->isPosted())
                                        <button type="button" wire:click="reverseTxn({{ $txn->id }})" wire:confirm="Reverse this transaction?" class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">No transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Profit-sharing rule --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-gray-900">Profit-Sharing Rule</h2>
                @can('finance_investment_rules.edit')
                    <button type="button" wire:click="startRule" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Set Rule</button>
                @endcan
            </div>

            @if ($rule)
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><p class="text-xs text-gray-400">Basis</p><p class="font-bold text-gray-900">{{ config('finance.investment_basis.' . $rule->basis) }}</p></div>
                    <div><p class="text-xs text-gray-400">Loss sharing</p><p class="font-bold text-gray-900">{{ $rule->loss_sharing ? 'Yes' : 'No (capped at zero)' }}</p></div>
                    <div><p class="text-xs text-gray-400">Fixed deduction</p><p class="font-bold text-gray-900">{{ number_format((float) $rule->fixed_deduction_pct, 2) }}%</p></div>
                    <div><p class="text-xs text-gray-400">Capital return</p><p class="font-bold text-gray-900">{{ config('finance.capital_return_modes.' . $rule->capital_return_mode) }}</p></div>
                </div>
                <p class="text-[11px] text-gray-400 mt-3">Since {{ $rule->effective_from->format('M j, Y') }}</p>
            @else
                <p class="text-sm text-amber-600 font-semibold">No profit-sharing rule set for this product yet. Investor distributions can't run until one exists.</p>
            @endif
        </div>
    @endif

    {{-- Transaction modal --}}
    @if ($showTxn)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg p-6">
                <h3 class="text-base font-bold text-gray-900">Record Capital Transaction</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Type</label>
                        <select wire:model="txn_type" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="investment">Investment (money in)</option>
                            <option value="withdrawal">Withdrawal (capital out)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Contributor</label>
                        <select wire:model="txn_investor_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Company</option>
                            @foreach ($investors as $investor)
                                <option value="{{ $investor->id }}">{{ $investor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                        <input type="number" step="0.01" min="0" wire:model="txn_amount" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('txn_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                        <input type="date" wire:model="txn_date" max="{{ now()->toDateString() }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('txn_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    @if ($txn_type === 'withdrawal')
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
                            <select wire:model="txn_reason" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                @foreach (config('finance.investment_withdrawal_reasons') as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ $txn_type === 'investment' ? 'Deposited into' : 'Paid from' }} account</label>
                        <select wire:model="txn_account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Select account</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('txn_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                        <textarea wire:model="txn_notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelTxn" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveTxn" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Ownership modal --}}
    @if ($showOwnership)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <h3 class="text-base font-bold text-gray-900">Set Ownership Split Manually</h3>
                @error('ownershipLines') <div class="mt-3 p-2.5 rounded-xl bg-red-50 text-xs font-semibold text-red-700">{{ $message }}</div> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Effective from</label>
                <input type="date" wire:model="ownership_date" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 mb-4">

                <div class="space-y-3">
                    @foreach ($ownershipLines as $i => $line)
                        <div wire:key="own-line-{{ $i }}" class="grid grid-cols-12 gap-3">
                            <div class="col-span-7">
                                <select wire:model="ownershipLines.{{ $i }}.investor_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">Company</option>
                                    @foreach ($investors as $investor)
                                        <option value="{{ $investor->id }}">{{ $investor->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-4">
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" wire:model.live="ownershipLines.{{ $i }}.percentage" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500 pr-7">
                                    <span class="absolute right-3 top-2.5 text-xs text-gray-400">%</span>
                                </div>
                            </div>
                            <div class="col-span-1 pt-2 text-right"><button type="button" wire:click="removeOwnershipLine({{ $i }})" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button></div>
                        </div>
                    @endforeach
                </div>
                <button type="button" wire:click="addOwnershipLine" class="mt-3 text-xs font-bold text-primary-600 hover:text-primary-800">+ Add row</button>

                <div class="mt-4 p-3 rounded-xl {{ abs($this->ownershipTotal - 100) < 0.05 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} text-sm font-bold text-center">
                    Total: {{ number_format($this->ownershipTotal, 2) }}%
                </div>

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelOwnership" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveOwnership" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Rule modal --}}
    @if ($showRule)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg p-6">
                <h3 class="text-base font-bold text-gray-900">Set Profit-Sharing Rule</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Effective from</label>
                        <input type="date" wire:model="rule_date" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Basis</label>
                        <select wire:model="rule_basis" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach (config('finance.investment_basis') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Model</label>
                        <select wire:model="rule_model" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach (config('finance.investment_models') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Fixed deduction before split (%)</label>
                        <input type="number" step="0.01" min="0" max="100" wire:model="rule_fixed_pct" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <p class="text-[11px] text-gray-400 mt-1">0 = plain percentage split. Above 0 supports a fixed-return-first model.</p>
                        @error('rule_fixed_pct') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Capital return</label>
                        <select wire:model="rule_capital_return" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach (config('finance.capital_return_modes') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">Informational — return actual capital via a Withdrawal transaction above.</p>
                    </div>
                    <div class="flex items-center gap-2 pt-6">
                        <input type="checkbox" wire:model="rule_loss_sharing" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <label class="text-sm font-semibold text-gray-700">Investor shares losses too</label>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                        <textarea wire:model="rule_notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelRule" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
                    <button type="button" wire:click="saveRule" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition">Save Rule</button>
                </div>
            </div>
        </div>
    @endif
</div>

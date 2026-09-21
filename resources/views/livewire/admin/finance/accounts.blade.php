<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Finance Accounts</h1>
            <p class="text-sm text-gray-500 mt-1">Cash, bank, mobile wallets and courier receivables. Balances are calculated from the ledger.</p>
        </div>
        @can('finance_accounts.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                Add Account
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ $editingId ? 'Edit Account' : 'New Account' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Name</label>
                    <input type="text" wire:model="name" placeholder="e.g. bKash Merchant"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Type</label>
                    <select wire:model="type" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach (config('finance.account_types') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Account / Wallet Number</label>
                    <input type="text" wire:model="account_number"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('account_number') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Sort Order</label>
                    <input type="number" min="0" wire:model="sort_order"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('sort_order') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @if (! $editingId)
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Opening Balance ({{ $symbol }})</label>
                        <input type="number" step="0.01" wire:model="opening_balance"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <p class="text-[11px] text-gray-400 mt-1">Use a negative number if the account starts overdrawn.</p>
                        @error('opening_balance') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Opening Balance Date</label>
                        <input type="date" wire:model="opening_balance_date"
                               class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('opening_balance_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="md:col-span-2 p-3 rounded-xl bg-gray-50 text-xs text-gray-500">
                        The opening balance is locked. To correct money in this account, post an adjustment in the Ledger.
                    </div>
                @endif

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    {{ $editingId ? 'Save Changes' : 'Create Account' }}
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </div>
    @endif

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-gray-900">All Accounts</h2>
                <p class="text-xs text-gray-400 mt-0.5">
                    Active total: <span class="font-bold {{ $total < 0 ? 'text-red-600' : 'text-gray-700' }}">{{ $symbol }}{{ number_format($total, 2) }}</span>
                </p>
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold text-gray-500 cursor-pointer">
                <input type="checkbox" wire:model.live="showArchived" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                Show archived
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Number</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Balance</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($accounts as $account)
                        @php $balance = (float) ($balances[$account->id] ?? 0); @endphp
                        <tr wire:key="account-{{ $account->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4 text-sm font-bold text-gray-900">{{ $account->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $account->type_label }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $account->account_number ?: '—' }}</td>
                            <td class="px-6 py-4 text-sm font-black text-right {{ $balance < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                {{ $symbol }}{{ number_format($balance, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $account->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $account->is_active ? 'Active' : 'Archived' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @can('finance_accounts.edit')
                                    <button type="button" wire:click="edit({{ $account->id }})"
                                            class="text-xs font-bold text-primary-600 hover:text-primary-800 mr-3">Edit</button>
                                @endcan
                                @can('finance_accounts.archive')
                                    @if ($account->is_active)
                                        <button type="button" wire:click="archive({{ $account->id }})"
                                                wire:confirm="Archive this account?"
                                                class="text-xs font-bold text-red-500 hover:text-red-700">Archive</button>
                                    @else
                                        <button type="button" wire:click="restore({{ $account->id }})"
                                                class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Restore</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">
                                No accounts yet. Add Cash, your bank and bKash to get started.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

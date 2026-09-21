<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Transfers</h1>
            <p class="text-sm text-gray-500 mt-1">Move money between your own accounts (bank → bKash, bKash → cash). Transfers are not income or expenses.</p>
        </div>
        @can('finance_transfers.create')
            <button type="button" wire:click="startCreate"
                    class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                New Transfer
            </button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">New Transfer</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="transfer_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('transfer_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                    <select wire:model="from_account_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->id }}">{{ $account->name }} ({{ $symbol }}{{ number_format((float) ($balances[$account->id] ?? 0), 2) }})</option>
                        @endforeach
                    </select>
                    @error('from_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">To</label>
                    <select wire:model="to_account_id"
                            class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->id }}">{{ $account->name }} ({{ $symbol }}{{ number_format((float) ($balances[$account->id] ?? 0), 2) }})</option>
                        @endforeach
                    </select>
                    @error('to_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="amount"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Fee ({{ $symbol }}, optional)</label>
                    <input type="number" step="0.01" min="0" wire:model="fee"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <p class="text-[11px] text-gray-400 mt-1">Charged to the “From” account and booked as an expense.</p>
                    @error('fee') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reference</label>
                    <input type="text" wire:model="reference" placeholder="Transaction ID"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('reference') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2"
                              class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Record Transfer
                </button>
                <button type="button" wire:click="cancel"
                        class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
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
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="text-right">
                <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">From → To</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Fee</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($transfers as $transfer)
                        <tr wire:key="transfer-{{ $transfer->id }}" class="hover:bg-gray-50/60 transition-colors {{ $transfer->isCompleted() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3 text-xs font-medium text-gray-500 whitespace-nowrap">
                                {{ $transfer->transfer_date->format('M j, Y') }}
                                <p class="text-[10px] text-gray-300">#{{ $transfer->id }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm font-semibold text-gray-700">{{ $transfer->from?->name }} → {{ $transfer->to?->name }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right text-gray-900 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $transfer->amount, 2) }}</td>
                            <td class="px-6 py-3 text-sm text-right text-gray-500 whitespace-nowrap">
                                {{ (float) $transfer->fee > 0 ? $symbol . number_format((float) $transfer->fee, 2) : '—' }}
                            </td>
                            <td class="px-6 py-3 text-xs text-gray-500">
                                {{ $transfer->reference ? 'Ref ' . $transfer->reference : '' }}
                                {{ $transfer->notes ? '· ' . \Illuminate\Support\Str::limit($transfer->notes, 50) : '' }}
                                @if ($transfer->creator)
                                    <p class="text-[10px] text-gray-300">by {{ $transfer->creator->name }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $transfer->isCompleted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $transfer->status }}
                                </span>
                                @if (! $transfer->isCompleted() && $transfer->reverse_reason)
                                    <p class="text-[10px] text-gray-400 mt-1 max-w-[180px]">{{ $transfer->reverse_reason }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @can('finance_transfers.reverse')
                                    @if ($transfer->isCompleted())
                                        <button type="button" wire:click="startReverse({{ $transfer->id }})"
                                                class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">No transfers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transfers->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $transfers->links() }}</div>
        @endif
    </div>

    @if ($reversingTransfer)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse transfer #{{ $reversingTransfer->id }}?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">
                    {{ $symbol }}{{ number_format((float) $reversingTransfer->amount, 2) }} goes back from
                    <b>{{ $reversingTransfer->to?->name }}</b> to <b>{{ $reversingTransfer->from?->name }}</b>.
                    @if ((float) $reversingTransfer->fee > 0)
                        The {{ $symbol }}{{ number_format((float) $reversingTransfer->fee, 2) }} fee is reversed too.
                    @endif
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
                            class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReverse" wire:loading.attr="disabled"
                            class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse Transfer</button>
                </div>
            </div>
        </div>
    @endif
</div>

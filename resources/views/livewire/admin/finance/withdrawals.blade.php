<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Owner Withdrawals</h1>
            <p class="text-sm text-gray-500 mt-1">Cash actually taken out for an owner. Tracked independently — never netted against their distributed profit share.</p>
        </div>
        @can('finance_withdrawals.create')
            <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Record Withdrawal</button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap gap-4">
        @foreach ($owners as $owner)
            <div class="px-4 py-3 rounded-2xl bg-white border border-gray-100 shadow-sm min-w-[150px]">
                <p class="text-xs font-semibold text-gray-500">{{ $owner->name }} — total withdrawn</p>
                <p class="text-lg font-black text-gray-900">{{ $symbol }}{{ number_format((float) ($totalsByOwner[$owner->id] ?? 0), 2) }}</p>
            </div>
        @endforeach
    </div>

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">Record Withdrawal</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Owner</label>
                    <select wire:model="business_owner_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select owner</option>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                        @endforeach
                    </select>
                    @error('business_owner_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="withdrawal_date" max="{{ now()->toDateString() }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('withdrawal_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="amount" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">From account</label>
                    <select wire:model="financial_account_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('financial_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reference</label>
                    <input type="text" wire:model="reference" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                </div>
            </div>
            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Record</button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Owner</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($withdrawals as $w)
                    <tr wire:key="wd-{{ $w->id }}" class="hover:bg-gray-50/60 transition-colors {{ $w->isPosted() ? '' : 'opacity-60' }}">
                        <td class="px-6 py-3 text-xs text-gray-500 whitespace-nowrap">{{ $w->withdrawal_date->format('M j, Y') }}</td>
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $w->owner?->name }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $w->account?->name }}</td>
                        <td class="px-6 py-3 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format((float) $w->amount, 2) }}</td>
                        <td class="px-6 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $w->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $w->status }}</span></td>
                        <td class="px-6 py-3 text-right whitespace-nowrap">
                            @can('finance_withdrawals.reverse')
                                @if ($w->isPosted())
                                    <button type="button" wire:click="startReverse({{ $w->id }})" class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">No withdrawals recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($withdrawals->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $withdrawals->links() }}</div>
        @endif
    </div>

    @if ($reversingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse this withdrawal?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">The amount returns to the account.</p>
                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="reverseDate" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('reverseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="reverseReason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reverseReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReverse" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReverse" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse</button>
                </div>
            </div>
        </div>
    @endif
</div>

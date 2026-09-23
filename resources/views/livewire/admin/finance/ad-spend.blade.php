<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Ad Spend</h1>
            <p class="text-sm text-gray-500 mt-1">Log what actually left your account. It splits into a direct expense per product automatically.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('finance_marketing.create')
                <button type="button" wire:click="startTopUp" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">Top Up Wallet</button>
                <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Log Spend</button>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Spend form --}}
    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">Log Spend</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Campaign</label>
                    <select wire:model="marketing_campaign_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select campaign</option>
                        @foreach ($campaigns as $campaign)
                            <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                        @endforeach
                    </select>
                    @error('marketing_campaign_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @if ($campaigns->isEmpty())
                        <p class="text-[11px] text-amber-600 mt-1">Create a campaign with an allocation first.</p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="spend_date" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('spend_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount spent ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="amount"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">USD note (optional)</label>
                    <input type="number" step="0.01" min="0" wire:model="amount_usd"
                           class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <p class="text-[11px] text-gray-400 mt-1">For your reference only — never posted.</p>
                    @error('amount_usd') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Paid from</label>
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
                    @error('reference') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" wire:loading.attr="disabled" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-60">
                    Log Spend
                </button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Top-up form --}}
    @if ($showTopUp)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-1">Top Up Wallet</h2>
            <p class="text-xs text-gray-400 mb-5">For a prepaid ad balance (e.g. a Meta Ads Wallet account). This is a transfer, not an expense.</p>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                    <select wire:model="tu_from" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('tu_from') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">To (wallet)</label>
                    <select wire:model="tu_to" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">No wallet account yet? Add one in Accounts, type "Other".</p>
                    @error('tu_to') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" wire:model="tu_amount" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('tu_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Date</label>
                    <input type="date" wire:model="tu_date" max="{{ now()->toDateString() }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('tu_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="saveTopUp" wire:loading.attr="disabled" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Top Up</button>
                <button type="button" wire:click="cancelTopUp" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Campaign</label>
                <select wire:model.live="campaignFilter" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All campaigns</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>
        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-50">
            <span class="text-xs text-gray-500">Total (filtered): <b class="text-gray-800">{{ $symbol }}{{ number_format($total, 2) }}</b></span>
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    {{-- List --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Campaign</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($spends as $s)
                        <tr wire:key="spend-{{ $s->id }}" class="hover:bg-gray-50/60 transition-colors {{ $s->isPosted() ? '' : 'opacity-60' }}">
                            <td class="px-6 py-3 text-xs font-medium text-gray-500 whitespace-nowrap">{{ $s->spend_date->format('M j, Y') }}</td>
                            <td class="px-6 py-3">
                                <p class="text-sm font-semibold text-gray-800">{{ $s->campaign?->name }}</p>
                                <p class="text-[11px] text-gray-400">{{ $s->campaign?->platform?->name }}{{ $s->reference ? ' · ' . $s->reference : '' }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-600">{{ $s->account?->name }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right text-gray-900 whitespace-nowrap">
                                {{ $symbol }}{{ number_format((float) $s->amount, 2) }}
                                @if ($s->amount_usd)
                                    <p class="text-[10px] font-normal text-gray-400">${{ number_format((float) $s->amount_usd, 2) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $s->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $s->status }}</span>
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap">
                                @can('finance_marketing.reverse')
                                    @if ($s->isPosted())
                                        <button type="button" wire:click="startReverse({{ $s->id }})" class="text-xs font-bold text-amber-600 hover:text-amber-800">Reverse</button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">No spend logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($spends->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $spends->links() }}</div>
        @endif
    </div>

    {{-- Reverse modal --}}
    @if ($reversing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse this spend entry?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">{{ $reversing->campaign?->name }}, {{ $symbol }}{{ number_format((float) $reversing->amount, 2) }} on {{ $reversing->spend_date->format('M j, Y') }}.</p>

                <label class="block text-xs font-bold text-gray-600 mb-1">Reversal date</label>
                <input type="date" wire:model="reverseDate" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @error('reverseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <label class="block text-xs font-bold text-gray-600 mb-1 mt-4">Reason</label>
                <textarea wire:model="reverseReason" rows="3" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                @error('reverseReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" wire:click="cancelReverse" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Back</button>
                    <button type="button" wire:click="confirmReverse" wire:loading.attr="disabled" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-xl transition">Reverse Entry</button>
                </div>
            </div>
        </div>
    @endif
</div>

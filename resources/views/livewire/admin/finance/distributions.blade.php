<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Profit Distributions</h1>
        <p class="text-sm text-gray-500 mt-1">Split a closed period's Net Profit into Reinvestment, Reserve and owner shares, using the rule and ownership split in effect at the time.</p>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-100 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @can('finance_distributions.create')
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-4">Run a Distribution</h2>
            @if ($closedUndistributed->isEmpty())
                <p class="text-sm text-gray-400">No closed periods are waiting to be distributed.</p>
            @else
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Period</label>
                        <select wire:model="runPeriodId" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Select a closed period</option>
                            @foreach ($closedUndistributed as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('runPeriodId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="button" wire:click="run" wire:confirm="Run this distribution? It is reversible, but plan to double-check the numbers first." class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Distribute</button>
                </div>
            @endif
        </div>
    @endcan

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Period</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Net Profit</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Reinvestment</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Reserve</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Distributed</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($distributions as $d)
                    <tr wire:key="dist-{{ $d->id }}" class="hover:bg-gray-50/60 transition-colors {{ $d->isPosted() ? '' : 'opacity-60' }}">
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $d->period?->name }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format((float) $d->net_profit, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format((float) $d->reinvestment_amount, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format((float) $d->reserve_amount, 2) }}</td>
                        <td class="px-6 py-3 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format((float) $d->distributable_amount, 2) }}</td>
                        <td class="px-6 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $d->isPosted() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $d->status }}</span></td>
                        <td class="px-6 py-3 text-right"><button type="button" wire:click="view({{ $d->id }})" class="text-xs font-bold text-primary-600 hover:text-primary-800">View</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">No distributions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($distributions->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $distributions->links() }}</div>
        @endif
    </div>

    @if ($viewing)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <div class="flex items-start justify-between">
                    <h3 class="text-base font-bold text-gray-900">{{ $viewing->period?->name }}</h3>
                    <button type="button" wire:click="closeView" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
                </div>
                <p class="text-xs text-gray-400 mt-1">
                    Rule: {{ number_format((float) $viewing->ruleVersion->reinvestment_pct, 0) }}% / {{ number_format((float) $viewing->ruleVersion->reserve_pct, 0) }}% / {{ number_format((float) $viewing->ruleVersion->distributable_pct, 0) }}%
                </p>

                @if (! $viewing->isPosted())
                    <p class="mt-2 p-2.5 rounded-xl bg-gray-50 text-xs text-gray-600">Reversed: {{ $viewing->reverse_reason }}</p>
                @endif

                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Net Profit</span><span class="font-bold">{{ $symbol }}{{ number_format((float) $viewing->net_profit, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Reinvestment</span><span>{{ $symbol }}{{ number_format((float) $viewing->reinvestment_amount, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Reserve</span><span>{{ $symbol }}{{ number_format((float) $viewing->reserve_amount, 2) }}</span></div>
                    <div class="flex justify-between border-t pt-2"><span class="font-bold text-gray-800">Distributable</span><span class="font-black">{{ $symbol }}{{ number_format((float) $viewing->distributable_amount, 2) }}</span></div>
                </div>

                <h4 class="text-xs font-bold text-gray-600 uppercase tracking-wider mt-5 mb-2">Owner shares</h4>
                <div class="divide-y divide-gray-50">
                    @foreach ($viewing->items as $item)
                        <div class="flex items-center justify-between py-2">
                            <span class="text-sm text-gray-700">{{ $item->owner?->name }} ({{ number_format((float) $item->percentage, 2) }}%)</span>
                            <span class="text-sm font-bold text-gray-900">{{ $symbol }}{{ number_format((float) $item->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($viewing->isPosted())
                    @can('finance_distributions.reverse')
                        <div class="flex justify-end mt-5">
                            <button type="button" wire:click="startReverse({{ $viewing->id }})" class="px-4 py-2.5 bg-white border border-amber-200 text-amber-700 text-sm font-bold rounded-xl hover:bg-amber-50 transition">Reverse distribution</button>
                        </div>
                    @endcan
                @endif
            </div>
        </div>
    @endif

    @if ($reversingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-bold text-gray-900">Reverse this distribution?</h3>
                <p class="text-xs text-gray-500 mt-1 mb-4">Every allocation and owner-share entry is reversed, and the period can be distributed again.</p>
                <label class="block text-xs font-bold text-gray-600 mb-1">Reason</label>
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

<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Profit Rules</h1>
            <p class="text-sm text-gray-500 mt-1">How Net Profit splits into Reinvestment, Reserve and Distributable. Always adds up to 100%.</p>
        </div>
        @can('finance_profit_rules.edit')
            <button type="button" wire:click="startCreate" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">New Rule</button>
        @endcan
    </div>

    @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">New Profit Rule</h2>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Effective from</label>
                    <input type="date" wire:model="effective_from" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('effective_from') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reinvestment %</label>
                    <input type="number" step="0.01" min="0" max="100" wire:model.live="reinvestment_pct" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Reserve %</label>
                    <input type="number" step="0.01" min="0" max="100" wire:model.live="reserve_pct" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Distributable %</label>
                    <input type="number" step="0.01" min="0" max="100" wire:model="distributable_pct" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    @error('distributable_pct') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold text-gray-600 mb-1">Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" wire:click="save" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">Save Rule</button>
                <button type="button" wire:click="cancel" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Effective From</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Reinvestment</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Reserve</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Distributable</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($history as $rule)
                    <tr wire:key="rule-{{ $rule->id }}">
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $rule->effective_from->format('M j, Y') }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-700">{{ number_format((float) $rule->reinvestment_pct, 2) }}%</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-700">{{ number_format((float) $rule->reserve_pct, 2) }}%</td>
                        <td class="px-6 py-3 text-sm text-right font-bold text-gray-900">{{ number_format((float) $rule->distributable_pct, 2) }}%</td>
                        <td class="px-6 py-3 text-xs text-gray-500">{{ $rule->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">No profit rule set yet. Distributions cannot run until one exists.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Stock Movements</h1>
        <p class="text-sm text-gray-500 mt-1">The permanent history of every unit that came in or went out.</p>
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Product</label>
                <select wire:model.live="productId" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All products</option>
                    @foreach ($productList as $p)
                        <option value="{{ $p->id }}">{{ \Illuminate\Support\Str::limit($p->name, 60) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Type</label>
                <select wire:model.live="type" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <option value="">All types</option>
                    @foreach (config('finance.movement_types') as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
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
        <div class="text-right mt-3">
            <button type="button" wire:click="clearFilters" class="text-xs font-bold text-gray-500 hover:text-primary-600">Clear filters</button>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Qty</th>
                        @if ($canCost)
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Unit Cost</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Value</th>
                        @endif
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Balance</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($movements as $m)
                        <tr wire:key="mv-{{ $m->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-3 text-xs font-medium text-gray-500 whitespace-nowrap">
                                {{ $m->movement_date->format('M j, Y') }}
                                <p class="text-[10px] text-gray-300">#{{ $m->id }}</p>
                            </td>
                            <td class="px-6 py-3 text-sm font-semibold text-gray-800">{{ \Illuminate\Support\Str::limit($names[$m->product_id] ?? 'Deleted product', 45) }}</td>
                            <td class="px-6 py-3 text-sm text-gray-600">{{ $m->type_label }}</td>
                            <td class="px-6 py-3 text-sm font-black text-right {{ $m->quantity > 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity) }}
                            </td>
                            @if ($canCost)
                                <td class="px-6 py-3 text-sm text-right text-gray-600">
                                    {{ $symbol }}{{ number_format((float) $m->unit_cost, 2) }}
                                    @if ($m->cost_missing)
                                        <p class="text-[10px] text-amber-600 font-bold">cost unknown</p>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-right text-gray-700">
                                    {{ (float) $m->total_cost < 0 ? '−' : '' }}{{ $symbol }}{{ number_format(abs((float) $m->total_cost), 2) }}
                                    @if (abs((float) $m->cost_variance) >= 0.005)
                                        <p class="text-[10px] text-amber-600 font-bold">correction {{ $symbol }}{{ number_format((float) $m->cost_variance, 2) }}</p>
                                    @endif
                                </td>
                            @endif
                            <td class="px-6 py-3 text-sm text-right text-gray-700 whitespace-nowrap">
                                {{ number_format($m->balance_qty) }}
                                @if ($canCost)
                                    <p class="text-[10px] text-gray-400">{{ $symbol }}{{ number_format((float) $m->balance_value, 2) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($m->notes, 70) ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canCost ? 8 : 6 }}" class="px-6 py-12 text-center text-sm text-gray-400">No stock movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $movements->links('livewire.admin.partials.pagination') }}</div>
        @endif
    </div>
</div>

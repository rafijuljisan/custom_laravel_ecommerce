<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Product P&L</h1>
            <p class="text-sm text-gray-500 mt-1">Contribution margin per product — revenue, cost of goods and direct expenses only. Overhead is not split between products.</p>
        </div>
        <div class="flex items-center gap-3">
            <select wire:model.live="periodId" class="w-full sm:w-64 rounded-xl border-gray-200 text-sm focus:border-primary-500 focus:ring-primary-500">
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->status }})</option>
                @endforeach
            </select>
            @if ($period)
                <button type="button" wire:click="exportCsv" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm whitespace-nowrap">Export CSV</button>
            @endif
        </div>
    </div>

    @if (! $period)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-10 text-center text-sm text-gray-400">
            No financial periods exist yet.
        </div>
    @else
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-900">{{ $period->name }}</h2>
                    <p class="text-xs text-gray-400">{{ $period->starts_on->format('M j, Y') }} – {{ $period->ends_on->format('M j, Y') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                    {{ $result['is_frozen'] ? 'bg-gray-200 text-gray-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $result['is_frozen'] ? 'Frozen at close' : 'Live (period open)' }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-50">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Revenue</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">COGS</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Direct Cost</th>
                            <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Contribution Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($result['by_product'] as $row)
                            <tr class="hover:bg-gray-50/60 transition-colors {{ is_null($row['product_id']) ? 'bg-amber-50/40' : '' }}">
                                <td class="px-6 py-3 text-sm {{ is_null($row['product_id']) ? 'italic text-amber-700' : 'font-bold text-gray-900' }}">
                                    {{ \Illuminate\Support\Str::limit($row['product_name'], 55) }}
                                </td>
                                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format($row['revenue'], 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format($row['cogs'], 2) }}</td>
                                <td class="px-6 py-3 text-sm text-right text-gray-700">{{ $symbol }}{{ number_format($row['direct_expense'], 2) }}</td>
                                <td class="px-6 py-3 text-sm font-black text-right {{ $row['contribution_margin'] < 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                    {{ $symbol }}{{ number_format($row['contribution_margin'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">No product-level revenue or cost in this period yet.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($result['by_product']->isNotEmpty())
                        <tfoot>
                            <tr class="border-t-2 border-gray-100">
                                <td class="px-6 py-3 text-sm font-black text-gray-900">Total</td>
                                <td class="px-6 py-3 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format($result['by_product']->sum('revenue'), 2) }}</td>
                                <td class="px-6 py-3 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format($result['by_product']->sum('cogs'), 2) }}</td>
                                <td class="px-6 py-3 text-sm font-black text-right text-gray-900">{{ $symbol }}{{ number_format($result['by_product']->sum('direct_expense'), 2) }}</td>
                                <td class="px-6 py-3 text-sm font-black text-right {{ $result['by_product']->sum('contribution_margin') < 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                    {{ $symbol }}{{ number_format($result['by_product']->sum('contribution_margin'), 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between">
                <span class="text-xs text-gray-500">Memo: total overhead this period (not allocated to any product above)</span>
                <span class="text-sm font-bold text-gray-700">{{ $symbol }}{{ number_format($result['indirect_expense'], 2) }}</span>
            </div>
        </div>
    @endif
</div>

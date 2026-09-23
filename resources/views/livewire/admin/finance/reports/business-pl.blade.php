<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Business P&L</h1>
            <p class="text-sm text-gray-500 mt-1">Revenue, cost of goods and expenses for the whole business, one period at a time.</p>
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
            No financial periods exist yet. One is created automatically with the first ledger entry.
        </div>
    @else
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-base font-bold text-gray-900">{{ $period->name }}</h2>
                    <p class="text-xs text-gray-400">{{ $period->starts_on->format('M j, Y') }} – {{ $period->ends_on->format('M j, Y') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                    {{ $result['is_frozen'] ? 'bg-gray-200 text-gray-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $result['is_frozen'] ? 'Frozen at close' : 'Live (period open)' }}
                </span>
            </div>

            <div class="space-y-3 max-w-xl">
                <div class="flex items-center justify-between py-2">
                    <span class="text-sm text-gray-600">Revenue</span>
                    <span class="text-sm font-bold text-gray-900">{{ $symbol }}{{ number_format($result['revenue'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-2 border-t border-gray-50">
                    <span class="text-sm text-gray-600">− Cost of Goods Sold</span>
                    <span class="text-sm font-bold text-red-600">{{ $symbol }}{{ number_format($result['cogs'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-2 border-t border-gray-50">
                    <span class="text-sm text-gray-600">− Direct Expenses</span>
                    <span class="text-sm font-bold text-red-600">{{ $symbol }}{{ number_format($result['direct_expense'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-3 border-t-2 border-gray-100">
                    <span class="text-sm font-bold text-gray-800">Gross Profit</span>
                    <span class="text-base font-black {{ $result['gross_profit'] < 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($result['gross_profit'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-2 border-t border-gray-50">
                    <span class="text-sm text-gray-600">− Indirect Expenses (overhead)</span>
                    <span class="text-sm font-bold text-red-600">{{ $symbol }}{{ number_format($result['indirect_expense'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-3 border-t-2 border-gray-900">
                    <span class="text-sm font-black text-gray-900">Net Profit</span>
                    <span class="text-xl font-black {{ $result['net_profit'] < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $symbol }}{{ number_format($result['net_profit'], 2) }}</span>
                </div>
            </div>

            @if ($period->isOpen())
                <p class="text-[11px] text-gray-400 mt-6">These numbers move as new entries are posted. Close the period in Periods to freeze them.</p>
            @endif
        </div>

        <div class="flex justify-end">
            <a href="{{ route('admin.finance.reports.product-pl', ['period' => $period->id]) }}" class="text-xs font-bold text-primary-600 hover:text-primary-800">View Product P&L for this period →</a>
        </div>
    @endif
</div>

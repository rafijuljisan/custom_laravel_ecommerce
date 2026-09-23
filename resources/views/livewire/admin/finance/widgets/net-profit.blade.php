<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">Net Profit</h2>
            <p class="text-xs text-gray-400 mt-0.5">{{ $period?->name ?? 'No period yet' }}</p>
        </div>
        @if ($period)
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $period->isOpen() ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                {{ $period->isOpen() ? 'Live' : 'Closed' }}
            </span>
        @endif
    </div>

    @if ($result)
        <p class="text-2xl font-black {{ $result['net_profit'] < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $symbol }}{{ number_format($result['net_profit'], 2) }}</p>
        <p class="text-xs text-gray-400 mt-1">Revenue {{ $symbol }}{{ number_format($result['revenue'], 2) }} · Gross {{ $symbol }}{{ number_format($result['gross_profit'], 2) }}</p>
    @else
        <p class="text-sm text-gray-400">No data yet for this period.</p>
    @endif

    <a href="{{ route('admin.finance.reports.business-pl') }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Open Business P&L →</a>
</div>

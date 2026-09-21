<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">Pending Approvals</h2>
            <p class="text-xs text-gray-400 mt-0.5">Expenses waiting for a decision</p>
        </div>
        <div class="text-right">
            <p class="text-2xl font-black {{ $count > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $count }}</p>
            @if ($count > 0)
                <p class="text-[11px] font-bold text-amber-600">{{ $symbol }}{{ number_format($total, 2) }}</p>
            @endif
        </div>
    </div>

    <div class="divide-y divide-gray-50">
        @forelse ($recent as $expense)
            <div class="flex items-center justify-between py-2.5">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-800 truncate">{{ $expense->description ?: $expense->category?->name }}</p>
                    <p class="text-[11px] text-gray-400">
                        {{ $expense->expense_date->format('M j') }} · {{ $expense->creator?->name ?? 'auto-generated' }}
                    </p>
                </div>
                <p class="text-sm font-black text-gray-900 ml-3 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $expense->amount, 2) }}</p>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-400">Nothing waiting. You're all caught up.</p>
        @endforelse
    </div>

    @if ($count > 0)
        <a href="{{ route('admin.finance.expenses', ['status' => 'pending']) }}"
           class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Review all →</a>
    @endif
</div>

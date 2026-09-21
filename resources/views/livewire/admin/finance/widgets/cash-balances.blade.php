<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-5">
        <div>
            <h2 class="text-base font-bold text-gray-900">Cash & Accounts</h2>
            <p class="text-xs text-gray-400 mt-0.5">Total across active accounts</p>
        </div>
        <p class="text-2xl font-black {{ $total < 0 ? 'text-red-600' : 'text-gray-900' }}">
            {{ $symbol }}{{ number_format($total, 2) }}
        </p>
    </div>

    <div class="divide-y divide-gray-50">
        @forelse ($rows as $row)
            <div class="flex items-center justify-between py-3">
                <div>
                    <p class="text-sm font-bold text-gray-800">{{ $row['name'] }}</p>
                    <p class="text-[11px] text-gray-400">{{ $row['type'] }}</p>
                </div>
                <p class="text-sm font-black {{ $row['balance'] < 0 ? 'text-red-600' : 'text-gray-900' }}">
                    {{ $symbol }}{{ number_format($row['balance'], 2) }}
                </p>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-gray-400">No accounts yet. Add your cash, bank and bKash accounts to get started.</p>
        @endforelse
    </div>
</div>

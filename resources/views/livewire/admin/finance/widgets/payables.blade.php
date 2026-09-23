<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">Owed to Vendors</h2>
            <p class="text-xs text-gray-400 mt-0.5">Unpaid purchase balances</p>
        </div>
        <p class="text-2xl font-black {{ $total > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($total, 2) }}</p>
    </div>

    <div class="divide-y divide-gray-50">
        @forelse ($byVendor as $row)
            <div class="flex items-center justify-between py-2.5">
                <p class="text-sm font-semibold text-gray-800 truncate">{{ $row->name }}</p>
                <p class="text-sm font-black text-gray-900 ml-3 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $row->due, 2) }}</p>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-400">You don't owe any vendor right now.</p>
        @endforelse
    </div>

    @if ($total > 0)
        <a href="{{ route('admin.finance.purchases', ['payment' => 'unpaid']) }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Review purchases →</a>
    @endif
</div>

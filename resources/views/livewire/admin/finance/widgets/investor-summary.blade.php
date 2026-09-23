<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100">
        <h2 class="text-base font-bold text-gray-900">Investors</h2>
        <p class="text-xs text-gray-400 mt-0.5">Product profit share and withdrawals, tracked separately.</p>
    </div>
    <div class="divide-y divide-gray-50">
        @forelse ($rows as $row)
            <div class="flex items-center justify-between px-6 py-3">
                <span class="text-sm font-bold text-gray-900">{{ $row['name'] }}</span>
                <span class="text-xs text-gray-500">Distributed <b class="text-emerald-700">{{ $symbol }}{{ number_format($row['distributed'], 2) }}</b> · Withdrawn {{ $symbol }}{{ number_format($row['withdrawn'], 2) }}</span>
            </div>
        @empty
            <p class="px-6 py-8 text-center text-sm text-gray-400">No investor activity yet.</p>
        @endforelse
    </div>
    <div class="px-6 py-3 border-t border-gray-100">
        <a href="{{ route('admin.finance.product-investments') }}" class="text-xs font-bold text-primary-600 hover:text-primary-800">Manage investments →</a>
    </div>
</div>

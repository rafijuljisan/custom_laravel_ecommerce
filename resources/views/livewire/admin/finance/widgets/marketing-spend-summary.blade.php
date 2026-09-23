<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">Ad Spend This Month</h2>
            <p class="text-xs text-gray-400 mt-0.5">By platform</p>
        </div>
        <p class="text-2xl font-black text-gray-900">{{ $symbol }}{{ number_format($total, 2) }}</p>
    </div>

    <div class="divide-y divide-gray-50">
        @forelse ($rows as $platform => $amount)
            <div class="flex items-center justify-between py-2.5">
                <p class="text-sm font-semibold text-gray-800">{{ $platform }}</p>
                <p class="text-sm font-black text-gray-900">{{ $symbol }}{{ number_format((float) $amount, 2) }}</p>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-400">No ad spend logged this month.</p>
        @endforelse
    </div>

    <a href="{{ route('admin.finance.ad-spend') }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Open ad spend →</a>
</div>

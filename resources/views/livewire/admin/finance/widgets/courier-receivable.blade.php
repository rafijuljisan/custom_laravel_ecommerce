<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">Couriers Owe You</h2>
            <p class="text-xs text-gray-400 mt-0.5">Delivered, not yet settled</p>
        </div>
        <p class="text-2xl font-black {{ $total > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $symbol }}{{ number_format($total, 2) }}</p>
    </div>

    <div class="divide-y divide-gray-50">
        @forelse ($rows as $row)
            <div class="flex items-center justify-between py-2.5">
                <div>
                    <p class="text-sm font-semibold text-gray-800">{{ config('finance.couriers.' . $row->courier_key, ucfirst($row->courier_key)) }}</p>
                    <p class="text-[11px] text-gray-400">{{ $row->parcels }} {{ \Illuminate\Support\Str::plural('parcel', $row->parcels) }}</p>
                </div>
                <p class="text-sm font-black text-gray-900 ml-3 whitespace-nowrap">{{ $symbol }}{{ number_format((float) $row->amount, 2) }}</p>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-400">Nothing waiting for a payout.</p>
        @endforelse
    </div>

    <a href="{{ route('admin.finance.settlements') }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Open settlements →</a>
</div>

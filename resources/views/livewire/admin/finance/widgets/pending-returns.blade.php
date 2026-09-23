<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <h2 class="text-base font-bold text-gray-900 mb-4">Returns Waiting</h2>

    <p class="text-2xl font-black {{ $orders > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $orders }} {{ \Illuminate\Support\Str::plural('order', $orders) }}</p>
    <p class="text-xs text-gray-400 mt-1">
        {{ number_format($units) }} units awaiting a Restock or Damaged decision{{ $canCost ? ', ' . $symbol . number_format($value, 2) . ' at cost' : '' }}
    </p>

    @if ($issues > 0)
        <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-700">
            {{ $issues }} {{ \Illuminate\Support\Str::plural('order', $issues) }} need attention (costing problems or unusual status changes).
        </div>
    @endif

    <a href="{{ route('admin.finance.returns') }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Open returns →</a>
</div>

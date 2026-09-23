<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 h-full">
    <h2 class="text-base font-bold text-gray-900 mb-4">Inventory Value</h2>

    <p class="text-2xl font-black text-gray-900">{{ $symbol }}{{ number_format($value, 2) }}</p>
    <p class="text-xs text-gray-400 mt-1">{{ number_format($units) }} units on hand, at average cost</p>

    @if ($negative > 0)
        <div class="mt-4 p-3 rounded-xl bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-700">
            {{ $negative }} {{ \Illuminate\Support\Str::plural('product', $negative) }} sold below zero stock. Record the purchase to correct their cost.
        </div>
    @endif

    <a href="{{ route('admin.finance.inventory') }}" class="inline-block mt-4 text-xs font-bold text-primary-600 hover:text-primary-800">Open inventory →</a>
</div>

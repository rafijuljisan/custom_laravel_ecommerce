@php
    $report      = \App\Support\CourierReport::forOrder($order);
    $pathaoShop  = $order->pathaoShopHistory();
    $lastChecked = collect([$order->fraud_checked_at, $order->steadfast_checked_at, $order->pathao_checked_at])
        ->filter()
        ->max();

    $statusClass = match ($order->fraud_status) {
        'fraud'      => 'bg-red-100 text-red-800',
        'suspicious' => 'bg-amber-100 text-amber-800',
        'safe'       => 'bg-emerald-100 text-emerald-800',
        default      => 'bg-gray-100 text-gray-600',
    };
@endphp

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="material-symbols-outlined text-gray-500 text-[20px]">verified_user</span>
            <h2 class="text-sm font-black text-gray-900">Fraud &amp; Courier Report</h2>
            @if ($order->fraud_status)
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusClass }}">{{ ucfirst($order->fraud_status) }}</span>
            @endif
            @if ($lastChecked)
                <span class="text-[11px] text-gray-400">Updated {{ $lastChecked->diffForHumans() }}</span>
            @endif
        </div>

        @if ($order->customer_phone)
            @can('fraud-checker.view')
                <a href="{{ route('admin.fraud-checker', ['phone' => $order->customer_phone]) }}"
                    class="ml-auto text-xs font-bold text-primary-600 hover:underline">Open in Fraud Checker</a>
            @endcan
            <button type="button" wire:click="checkAllCouriers"
                wire:loading.attr="disabled" wire:target="checkAllCouriers"
                class="text-xs font-bold text-white bg-gray-900 hover:bg-gray-800 disabled:opacity-60 px-3 py-1.5 rounded-lg transition">
                <span wire:loading.remove wire:target="checkAllCouriers">Check All Couriers</span>
                <span wire:loading wire:target="checkAllCouriers">Checking…</span>
            </button>
        @endif
    </div>

    @if ($order->is_flagged)
        <div class="bg-red-50 border border-red-200 rounded-xl p-3.5">
            <div class="flex items-center justify-between mb-2">
                <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">🚩 Flagged for Review</h4>
                <button type="button" wire:click="unflagOrder"
                    class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1 rounded-lg transition">Clear</button>
            </div>
            @if (is_array($order->flag_reasons))
                <ul class="space-y-1">
                    @foreach ($order->flag_reasons as $reason)
                        <li class="text-xs text-red-700">• {{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <x-admin.courier-report :report="$report" retry="retryCourier" />

    @if ($pathaoShop !== null && $pathaoShop['total'] > 0)
        <p class="text-xs text-gray-600 bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
            <span class="font-bold">Pathao history with your shop:</span>
            {{ $pathaoShop['total'] }} parcel(s), {{ $pathaoShop['delivered'] }} delivered,
            {{ $pathaoShop['returned'] }} returned, {{ $pathaoShop['other'] }} other
        </p>
    @endif

    <div class="flex items-center gap-2">
        @if ($order->fraud_status !== 'fraud')
            <button type="button" wire:click="markAsFraud"
                wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                class="flex-1 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">
                Mark Fraud
            </button>
        @endif
        @if ($order->fraud_status !== 'safe')
            <button type="button" wire:click="markAsSafe"
                class="flex-1 text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-2 rounded-lg transition">
                Mark Safe
            </button>
        @endif
    </div>
</div>

<div class="max-w-5xl mx-auto space-y-4" wire:init="loadFromLink">
    <div>
        <h1 class="text-xl font-bold text-gray-900">Fraud Checker</h1>
        <p class="text-xs text-gray-500 mt-1">Check a customer's delivery history across all couriers.</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <form wire:submit="search" class="flex flex-col sm:flex-row gap-2">
            <input type="text" wire:model="phone" inputmode="tel" maxlength="20" placeholder="017XXXXXXXX" autofocus
                class="flex-1 min-w-0 rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-orange-500">
            <button type="submit" wire:loading.attr="disabled" wire:target="search, recheck, loadFromLink"
                class="px-6 py-3 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-60 text-white text-sm font-bold transition">
                রিপোর্ট দেখুন
            </button>
        </form>
        @error('phone') <p class="text-red-600 text-xs font-bold mt-2">{{ $message }}</p> @enderror
    </div>

    <div wire:loading.flex wire:target="search, recheck, loadFromLink"
        class="items-center justify-center gap-2 bg-white rounded-2xl border border-gray-100 p-6 text-sm font-semibold text-gray-500">
        <span class="material-symbols-outlined text-[20px] animate-spin">progress_activity</span>
        Checking couriers…
    </div>

    @if ($report)
        <div wire:loading.remove wire:target="search, recheck, loadFromLink" class="space-y-4">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold text-gray-700">
                            Your Number <span class="font-mono text-orange-600">{{ $checkedPhone }}</span>
                        </p>
                        <p class="text-[11px] text-gray-400">
                            Checked {{ \Illuminate\Support\Carbon::parse($result['checked_at'])->diffForHumans() }}
                        </p>
                    </div>
                    <button type="button" wire:click="recheck"
                        class="text-xs font-bold text-white bg-gray-900 hover:bg-gray-800 px-3 py-1.5 rounded-lg transition">
                        Check Again
                    </button>
                </div>

                @if ($listed)
                    <div class="rounded-xl border px-4 py-3 text-xs font-semibold {{ $listed->list_type === 'blacklist' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}">
                        This number is on your {{ $listed->list_type }}.
                        @if ($listed->reason)
                            <span class="font-medium">{{ $listed->reason }}</span>
                        @endif
                    </div>
                @endif

                <x-admin.courier-report :report="$report" retry="retryCourier" />
            </div>

            @if ($shop)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-black text-gray-900">History with your shop</h2>

                    @if ($shop['counts']['total'] === 0)
                        <p class="text-xs text-gray-400">No orders from this number.</p>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                            @foreach ($shop['counts'] as $label => $value)
                                <div class="border border-gray-200 rounded-xl py-2">
                                    <p class="text-lg font-bold text-gray-900">{{ $value }}</p>
                                    <p class="text-[10px] font-bold text-gray-500 uppercase">{{ $label }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="divide-y divide-gray-100">
                            @foreach ($shop['orders'] as $order)
                                <a href="{{ route('admin.orders.show', $order->id) }}" wire:key="fc-order-{{ $order->id }}"
                                    class="flex items-center justify-between gap-3 py-2 hover:bg-gray-50 transition">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-mono font-bold text-gray-800">#{{ $order->order_number ?? $order->id }}</span>
                                        <span class="block text-[11px] text-gray-400 truncate">{{ $order->customer_name }} · {{ $order->created_at->format('d M Y') }}</span>
                                    </span>
                                    <span class="flex items-center gap-2 shrink-0">
                                        <x-admin.status-pill :status="$order->status" />
                                        <span class="text-xs font-mono font-bold text-gray-700">৳{{ number_format($order->total, 2) }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>

                        @if ($shop['counts']['total'] > $shop['orders']->count())
                            <p class="text-[10px] text-gray-400">Showing the latest {{ $shop['orders']->count() }} orders.</p>
                        @endif
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>

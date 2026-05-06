<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-12">

    {{-- Error flash (e.g. redirected from admin with no access) --}}
    @if (session('error'))
        <div class="mb-6 flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-100
                    text-red-700 rounded-xl text-sm font-bold">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707
                7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414
                1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1
                1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Dashboard</h1>
                <p class="text-sm text-gray-500 mt-1">Welcome back, {{ auth()->user()->name }}!</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700 transition">
                    Log Out
                </button>
            </form>
        </div>

        <h2 class="text-lg font-bold text-gray-800 mb-4">Order History</h2>

        @if ($orders->isEmpty())
            <div class="bg-gray-50 rounded-xl p-8 text-center border border-gray-200 text-gray-500">
                You haven't placed any orders yet.
                <a href="{{ route('shop') }}" class="text-primary-600 font-bold hover:underline">Start shopping</a>.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    @php
                        $statusColors = [
                            'pending'    => 'bg-yellow-100 text-yellow-700',
                            'processing' => 'bg-blue-100 text-blue-700',
                            'shipped'    => 'bg-indigo-100 text-indigo-700',
                            'delivered'  => 'bg-green-100 text-green-700',
                            'cancelled'  => 'bg-red-100 text-red-700',
                        ];
                        $color      = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700';
                        $isExpanded = $expandedOrderId === $order->id;
                    @endphp

                    <div class="border border-gray-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition">

                        {{-- Row summary (always visible) --}}
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 bg-white cursor-pointer select-none"
                             wire:click="toggleOrder({{ $order->id }})">

                            {{-- Left: order meta --}}
                            <div class="flex items-start gap-4">
                                {{-- Chevron --}}
                                <div class="mt-1 flex-shrink-0 text-gray-400 transition-transform {{ $isExpanded ? 'rotate-90' : '' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </div>

                                <div>
                                    <p class="font-bold text-gray-900 text-sm">
                                        #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $order->created_at->format('d M Y') }}</p>

                                    {{-- Tracking badge --}}
                                    @if ($order->tracking_number)
                                        <span class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 text-[10px] font-bold
                                                     bg-blue-50 text-blue-700 border border-blue-100 rounded-md uppercase tracking-wide">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/>
                                            </svg>
                                            {{ $order->tracking_number }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Right: total + status --}}
                            <div class="flex items-center gap-4 ml-8 sm:ml-0">
                                <span class="font-bold text-gray-900 text-sm">৳{{ number_format($order->total, 2) }}</span>
                                <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-full tracking-wide {{ $color }}">
                                    {{ $order->status }}
                                </span>
                                <a href="{{ route('order.success', $order->id) }}"
                                   wire:click.stop
                                   class="text-primary-600 font-semibold hover:text-primary-700 transition text-xs">
                                    Invoice
                                </a>
                            </div>
                        </div>

                        {{-- Expanded detail panel --}}
                        @if ($isExpanded)
                            <div class="border-t border-gray-100 bg-gray-50/50 px-5 py-6 space-y-6">

                                {{-- Shipping + tracking info grid --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                                    {{-- Shipping zone --}}
                                    <div class="bg-white rounded-xl border border-gray-100 p-4">
                                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Delivery</p>
                                        @if ($order->shippingZone)
                                            <p class="text-sm font-bold text-gray-900">{{ $order->shippingZone->name }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                Shipping charge:
                                                <span class="font-bold text-gray-700">৳{{ number_format($order->shipping_cost, 2) }}</span>
                                            </p>
                                        @else
                                            <p class="text-sm text-gray-500">—</p>
                                        @endif
                                    </div>

                                    {{-- Tracking number --}}
                                    <div class="bg-white rounded-xl border border-gray-100 p-4">
                                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Shipment Tracking</p>
                                        @if ($order->tracking_number)
                                            <p class="text-sm font-bold font-mono text-gray-900">{{ $order->tracking_number }}</p>
                                            @if ($order->tracking_url)
                                                <a href="{{ $order->tracking_url }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-primary-600 hover:text-primary-700 transition">
                                                    Track your parcel
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                    </svg>
                                                </a>
                                            @endif
                                        @else
                                            <p class="text-xs text-gray-400">
                                                Not yet assigned — check back once your order is shipped.
                                            </p>
                                        @endif
                                    </div>

                                </div>

                                {{-- Order items --}}
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-3">Items</p>
                                    <div class="space-y-2">
                                        @foreach ($order->items as $item)
                                            <div class="flex items-center justify-between bg-white border border-gray-100 rounded-xl px-4 py-3">
                                                <div>
                                                    <p class="text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                                    @if ($item->variant_name)
                                                        <p class="text-[10px] text-primary-600 font-bold uppercase tracking-wide mt-0.5">
                                                            {{ $item->variant_name }}
                                                        </p>
                                                    @endif
                                                    <p class="text-xs text-gray-500 mt-0.5">
                                                        Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}
                                                    </p>
                                                </div>
                                                <span class="font-bold text-sm text-gray-900">
                                                    ৳{{ number_format($item->subtotal, 2) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Totals --}}
                                <div class="bg-white border border-gray-100 rounded-xl px-5 py-4 space-y-2 text-sm">
                                    <div class="flex justify-between text-gray-500">
                                        <span>Subtotal</span>
                                        <span class="font-bold text-gray-800">৳{{ number_format($order->subtotal, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-gray-500">
                                        <span>Shipping</span>
                                        @if ($order->shipping_cost == 0)
                                            <span class="font-bold text-green-600">Free</span>
                                        @else
                                            <span class="font-bold text-gray-800">৳{{ number_format($order->shipping_cost, 2) }}</span>
                                        @endif
                                    </div>
                                    <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                                        <span class="font-bold text-gray-900">Total Paid</span>
                                        <span class="text-lg font-extrabold text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                                    </div>
                                </div>

                                {{-- Status history --}}
                                @if ($order->statusHistory->isNotEmpty())
                                    <div>
                                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-3">Status History</p>
                                        <div class="space-y-3">
                                            @foreach ($order->statusHistory->sortByDesc('created_at') as $history)
                                                <div class="flex items-start gap-3 text-sm">
                                                    <div class="w-2 h-2 rounded-full bg-primary-500 mt-2 flex-shrink-0"></div>
                                                    <div>
                                                        <span class="font-bold text-gray-800 capitalize">{{ $history->status }}</span>
                                                        @if ($history->note)
                                                            <span class="text-gray-500 text-xs ml-1">— {{ $history->note }}</span>
                                                        @endif
                                                        <p class="text-xs text-gray-400 mt-0.5">
                                                            {{ $history->created_at->format('d M Y, h:i A') }}
                                                        </p>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                            </div>
                        @endif

                    </div>
                @endforeach
            </div>
        @endif

    </div>
</div>

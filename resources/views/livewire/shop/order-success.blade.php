<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    {{-- Success Header --}}
    <div class="text-center mb-8">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Order Confirmed!</h1>
        <p class="text-gray-500">Thank you for your purchase. We'll get it to you soon.</p>
    </div>

    {{-- Order Card --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">

        {{-- Order Header --}}
        <div class="bg-indigo-600 px-6 py-4 flex items-center justify-between">
            <div>
                <p class="text-indigo-200 text-xs">Order Number</p>
                <p class="text-white font-bold text-lg">{{ $order->order_number }}</p>
            </div>
            <div class="text-right">
                <p class="text-indigo-200 text-xs">Date</p>
                <p class="text-white font-semibold text-sm">{{ $order->created_at->format('d M Y') }}</p>
            </div>
        </div>

        <div class="p-6 space-y-6">

            {{-- Status Badges --}}
            <div class="flex flex-wrap gap-2">
                <span class="px-3 py-1.5 bg-yellow-100 text-yellow-800 text-xs font-bold rounded-full">
                    📦 {{ ucfirst($order->status) }}
                </span>
                <span class="px-3 py-1.5 {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }} text-xs font-bold rounded-full">
                    💳 {{ ucfirst($order->payment_status) }}
                </span>
                <span class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-bold rounded-full uppercase">
                    {{ str_replace('_', ' ', $order->payment_method) }}
                </span>
            </div>

            {{-- Items --}}
            <div>
                <h3 class="text-sm font-bold text-gray-900 mb-3">Items Ordered</h3>
                <div class="space-y-3">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $item->product_name }}</p>
                                @if ($item->variant_name)
                                    <p class="text-xs text-gray-400">{{ $item->variant_name }}</p>
                                @endif
                                <p class="text-xs text-gray-400">Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                            </div>
                            <span class="text-sm font-bold text-gray-900">৳{{ number_format($item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Totals --}}
            <div class="border-t border-gray-100 pt-4 space-y-2 text-sm">
                <div class="flex justify-between text-gray-500">
                    <span>Subtotal</span>
                    <span>৳{{ number_format($order->subtotal, 2) }}</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Shipping</span>
                    <span>{{ $order->shipping_cost == 0 ? 'Free' : '৳' . number_format($order->shipping_cost, 2) }}</span>
                </div>
                <div class="flex justify-between font-bold text-base text-gray-900 pt-2 border-t border-gray-100">
                    <span>Total Paid</span>
                    <span>৳{{ number_format($order->total, 2) }}</span>
                </div>
            </div>

            {{-- Delivery Info --}}
            <div class="bg-gray-50 rounded-xl p-4 text-sm">
                <h4 class="font-semibold text-gray-700 mb-2">Delivery To</h4>
                <p class="text-gray-600">{{ $order->customer_name }}</p>
                <p class="text-gray-500">{{ $order->shipping_address }}, {{ $order->city }}</p>
                <p class="text-gray-500">{{ $order->customer_phone }}</p>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div class="border-t border-gray-100 px-6 py-4 flex flex-col sm:flex-row gap-3">
            <a href="{{ route('shop') }}"
               class="flex-1 text-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl transition text-sm">
                Continue Shopping
            </a>
            <a href="{{ route('home') }}"
               class="flex-1 text-center border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-3 rounded-xl transition text-sm">
                Go to Home
            </a>
        </div>
    </div>
</div>

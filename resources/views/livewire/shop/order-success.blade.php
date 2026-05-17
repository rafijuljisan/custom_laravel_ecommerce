<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">

    {{-- Success Header --}}
    <div class="text-center mb-10">
        <div class="w-24 h-24 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-green-100 relative">
            {{-- Little decorative circles --}}
            <div class="absolute -top-1 -right-1 w-3 h-3 bg-green-200 rounded-full"></div>
            <div class="absolute bottom-2 -left-2 w-4 h-4 bg-green-100 rounded-full"></div>

            <svg class="w-12 h-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mb-3 tracking-tight">Order Confirmed!</h1>
        <p class="text-gray-500 text-base">Thank you for your purchase. We are preparing your order for shipment.</p>
    </div>

    {{-- Order Card --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-lg overflow-hidden">

        {{-- Order Header --}}
        <div class="bg-gradient-to-r from-primary-700 to-primary-600 px-6 sm:px-8 py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-primary-100 text-xs font-semibold uppercase tracking-wider mb-1">Order Number</p>
                <p class="text-white font-bold text-xl tracking-tight">{{ $order->order_number }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-primary-100 text-xs font-semibold uppercase tracking-wider mb-1">Date Placed</p>
                <p class="text-white font-semibold text-sm">{{ $order->created_at->format('d M Y, h:i A') }}</p>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-8">

            {{-- Status Badges --}}
            <div class="flex flex-wrap gap-2.5">
                <span class="px-3 py-1.5 bg-yellow-50 text-yellow-700 border border-yellow-200 text-xs font-bold rounded-lg flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    {{ ucfirst($order->status) }}
                </span>

                <span class="px-3 py-1.5 text-xs font-bold rounded-lg flex items-center gap-1.5 border
                             {{ $order->payment_status === 'paid' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    {{ ucfirst($order->payment_status) }}
                </span>

                <span class="px-3 py-1.5 bg-gray-50 text-gray-700 border border-gray-200 text-xs font-bold rounded-lg flex items-center gap-1.5 uppercase">
                    {{ str_replace('_', ' ', $order->payment_method) }}
                </span>
            </div>

            {{-- Items --}}
            <div>
                <h3 class="text-sm font-extrabold text-gray-900 mb-4 tracking-wide uppercase">Items Ordered</h3>
                <div class="space-y-3">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between bg-gray-50/50 border border-gray-100 rounded-2xl px-4 py-3 sm:p-4">
                            <div class="pr-4">
                                <p class="text-sm font-bold text-gray-800 leading-tight mb-1">{{ $item->product_name }}</p>
                                @if ($item->variant_name)
                                    <p class="text-xs font-medium text-primary-600 bg-primary-50 inline-block px-2 py-0.5 rounded-md mb-1">{{ $item->variant_name }}</p>
                                @endif
                                <p class="text-[11px] text-gray-500 font-medium">Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                            </div>
                            <span class="text-sm font-extrabold text-gray-900 shrink-0">৳{{ number_format($item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Summary & Delivery Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 border-t border-gray-100 pt-8">

                {{-- Delivery Info --}}
                <div class="order-2 sm:order-1">
                    <h4 class="text-xs font-extrabold text-gray-400 mb-3 tracking-wide uppercase flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Delivery To
                    </h4>
                    <div class="bg-primary-50/50 rounded-2xl p-4 border border-primary-100/50 text-sm">
                        <p class="font-bold text-gray-800 mb-1">{{ $order->customer_name }}</p>
                        <p class="text-gray-600 leading-relaxed mb-1">{{ $order->shipping_address }}, {{ $order->city }}</p>
                        <p class="text-gray-500 font-medium">{{ $order->customer_phone }}</p>
                    </div>
                </div>

                {{-- Totals --}}
                <div class="order-1 sm:order-2 space-y-3 text-sm">
                    <div class="flex justify-between text-gray-500 font-medium">
                        <span>Subtotal</span>
                        <span class="text-gray-900 font-bold">৳{{ number_format($order->subtotal, 2) }}</span>
                    </div>

                    @if($order->subtotal - $order->total + $order->shipping_cost > 0)
                        <div class="flex justify-between text-green-600 font-medium">
                            <span>Discount</span>
                            <span class="font-bold">−৳{{ number_format($order->subtotal - $order->total + $order->shipping_cost, 2) }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between text-gray-500 font-medium">
                        <span>Shipping</span>
                        @if ($order->shipping_cost == 0)
                            <span class="text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded">Free</span>
                        @else
                            <span class="text-gray-900 font-bold">৳{{ number_format($order->shipping_cost, 2) }}</span>
                        @endif
                    </div>

                    <div class="flex justify-between items-center font-bold text-base text-gray-900 pt-3 mt-1 border-t border-gray-100">
                        <span>Total Paid</span>
                        <span class="text-xl font-extrabold text-primary-600 tracking-tight">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div class="bg-gray-50 border-t border-gray-100 px-6 sm:px-8 py-5 flex flex-col sm:flex-row gap-3">
            <a href="{{ route('shop') }}"
               class="flex-1 flex items-center justify-center gap-2 text-center bg-primary-600 hover:bg-primary-700 text-white font-bold py-3.5 rounded-xl transition duration-300 shadow-sm hover:shadow text-sm">
                Continue Shopping
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
            <a href="{{ route('home') }}"
               class="flex-1 flex items-center justify-center gap-2 text-center bg-white border border-gray-200 hover:border-gray-300 hover:bg-gray-50 text-gray-700 font-bold py-3.5 rounded-xl transition text-sm">
                Return to Home
            </a>
        </div>
    </div>
    @push('scripts')
    <script>
        // GA4 Purchase
        window.trackEvent('purchase', {
            transaction_id: '{{ $order->order_number }}',
            value: {{ $order->total }},
            currency:       'BDT',
        });

        // Facebook Pixel Purchase
        if (typeof fbq !== 'undefined') {
            fbq('track', 'Purchase', {
                value: {{ $order->total }},
                currency: 'BDT',
                order_id: '{{ $order->order_number }}',
            });
        }
    </script>
    @endpush
</div>

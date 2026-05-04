<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <h1 class="text-2xl font-bold text-gray-900 mb-6">Shopping Cart</h1>

    @if ($cart->isEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-16 text-center">
            <svg class="w-20 h-20 text-gray-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                      d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
            </svg>
            <h2 class="text-xl font-bold text-gray-700 mb-2">Your cart is empty</h2>
            <p class="text-gray-400 mb-6 text-sm">Looks like you haven't added anything yet.</p>
            <a href="{{ route('shop') }}"
               class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-2xl transition">
                Start Shopping
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Cart Items --}}
            <div class="lg:col-span-2 space-y-3">
                @foreach ($cart as $key => $item)
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex gap-4">

                        {{-- Image --}}
                        <a href="{{ route('product.detail', $item['slug']) }}"
                           class="flex-shrink-0 w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden bg-gray-50 border border-gray-100">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-300">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/>
                                    </svg>
                                </div>
                            @endif
                        </a>

                        {{-- Info --}}
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('product.detail', $item['slug']) }}"
                               class="text-sm font-semibold text-gray-900 hover:text-indigo-600 transition line-clamp-2">
                                {{ $item['name'] }}
                            </a>
                            @if ($item['variant'])
                                <p class="text-xs text-gray-400 mt-0.5">{{ $item['variant'] }}</p>
                            @endif
                            <p class="text-sm font-bold text-indigo-600 mt-1">৳{{ number_format($item['price'], 2) }}</p>

                            {{-- Qty Controls --}}
                            <div class="flex items-center justify-between mt-3">
                                <div class="flex items-center gap-2">
                                    <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] - 1 }})"
                                            class="w-7 h-7 rounded-lg border border-gray-200 flex items-center justify-center text-gray-600 hover:border-indigo-400 text-sm font-bold transition">
                                        −
                                    </button>
                                    <span class="w-8 text-center text-sm font-semibold">{{ $item['quantity'] }}</span>
                                    <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] + 1 }})"
                                            class="w-7 h-7 rounded-lg border border-gray-200 flex items-center justify-center text-gray-600 hover:border-indigo-400 text-sm font-bold transition">
                                        +
                                    </button>
                                </div>

                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-bold text-gray-900">
                                        ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                                    </span>
                                    <button wire:click="remove('{{ $key }}')"
                                            class="text-red-400 hover:text-red-600 transition p-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Continue Shopping --}}
                <a href="{{ route('shop') }}"
                   class="inline-flex items-center gap-2 text-sm text-indigo-600 hover:text-indigo-800 font-medium mt-2">
                    ← Continue Shopping
                </a>
            </div>

            {{-- Order Summary --}}
            <div class="space-y-4">

                {{-- Coupon --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-bold text-gray-900 mb-3">Coupon Code</h3>

                    @if ($appliedCoupon)
                        <div class="flex items-center justify-between bg-green-50 border border-green-200 rounded-xl px-3 py-2.5">
                            <span class="text-sm font-semibold text-green-700">{{ $appliedCoupon }} applied</span>
                            <button wire:click="removeCoupon" class="text-red-400 hover:text-red-600 text-xs font-medium">Remove</button>
                        </div>
                        <p class="text-xs text-green-600 mt-1.5 font-medium">{{ $couponSuccess }}</p>
                    @else
                        <div class="flex gap-2">
                            <input type="text" wire:model="couponCode"
                                   placeholder="Enter coupon code"
                                   class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 uppercase">
                            <button wire:click="applyCoupon"
                                    class="bg-gray-900 hover:bg-gray-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                                Apply
                            </button>
                        </div>
                        @if ($couponError)
                            <p class="text-xs text-red-500 mt-1.5">{{ $couponError }}</p>
                        @endif
                    @endif
                </div>

                {{-- Summary --}}
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                    <h3 class="text-sm font-bold text-gray-900 mb-4">Order Summary</h3>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span class="font-medium text-gray-900">৳{{ number_format($subtotal, 2) }}</span>
                        </div>
                        @if ($discount > 0)
                            <div class="flex justify-between text-green-600">
                                <span>Coupon Discount</span>
                                <span class="font-semibold">−৳{{ number_format($discount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-gray-600">
                            <span>Shipping</span>
                            @if ($shipping === 0)
                                <span class="text-green-600 font-semibold">Free</span>
                            @else
                                <span class="font-medium text-gray-900">৳{{ number_format($shipping, 2) }}</span>
                            @endif
                        </div>
                        @if ($shipping > 0)
                            <p class="text-xs text-gray-400">Add ৳{{ number_format(999 - $subtotal, 2) }} more for free shipping</p>
                        @endif

                        <div class="border-t border-gray-100 pt-3 flex justify-between font-bold text-base text-gray-900">
                            <span>Total</span>
                            <span>৳{{ number_format($total, 2) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('checkout') }}"
                       class="mt-5 w-full flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 rounded-2xl transition text-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Proceed to Checkout
                    </a>

                    {{-- Payment Icons --}}
                    <div class="mt-4 flex items-center justify-center gap-2 flex-wrap">
                        @foreach(['bKash', 'Nagad', 'Rocket', 'Card'] as $method)
                            <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded-lg">{{ $method }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

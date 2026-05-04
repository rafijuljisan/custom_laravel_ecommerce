<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <h1 class="text-2xl font-bold text-gray-900 mb-6">Checkout</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left: Form --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Contact Info --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-6 h-6 bg-indigo-600 text-white rounded-full flex items-center justify-center text-xs font-bold">1</span>
                    Contact Information
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Full Name *</label>
                        <input type="text" wire:model="customer_name"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('customer_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Email *</label>
                        <input type="email" wire:model="customer_email"
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('customer_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Phone *</label>
                        <input type="text" wire:model="customer_phone" placeholder="+880..."
                               class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('customer_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Shipping --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-6 h-6 bg-indigo-600 text-white rounded-full flex items-center justify-center text-xs font-bold">2</span>
                    Shipping Address
                </h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Full Address *</label>
                        <textarea wire:model="shipping_address" rows="2" placeholder="House, Road, Area..."
                                  class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        @error('shipping_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1.5">City *</label>
                            <input type="text" wire:model="city"
                                   class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Postal Code</label>
                            <input type="text" wire:model="postal_code"
                                   class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Order Notes (optional)</label>
                        <textarea wire:model="notes" rows="2" placeholder="Any special instructions..."
                                  class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>
            </div>

            {{-- Payment --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-6 h-6 bg-indigo-600 text-white rounded-full flex items-center justify-center text-xs font-bold">3</span>
                    Payment Method
                </h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach([
                        ['cod',    '🚚', 'Cash on Delivery'],
                        ['bkash',  '📱', 'bKash'],
                        ['nagad',  '💳', 'Nagad'],
                        ['card',   '💳', 'Card'],
                    ] as [$value, $icon, $label])
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="payment_method" value="{{ $value }}" class="sr-only">
                            <div class="border-2 rounded-xl p-3 text-center transition
                                        {{ $payment_method === $value
                                            ? 'border-indigo-600 bg-indigo-50'
                                            : 'border-gray-200 hover:border-indigo-300' }}">
                                <span class="text-xl block mb-1">{{ $icon }}</span>
                                <span class="text-xs font-semibold text-gray-700">{{ $label }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right: Summary --}}
        <div class="space-y-4">

            {{-- Coupon --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <h3 class="text-sm font-bold text-gray-900 mb-3">Coupon Code</h3>
                <div class="flex gap-2">
                    <input type="text" wire:model="coupon_code"
                           placeholder="Enter code"
                           class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 uppercase">
                    <button wire:click="applyCoupon"
                            class="bg-gray-900 text-white text-sm font-semibold px-4 py-2 rounded-xl hover:bg-gray-700 transition">
                        Apply
                    </button>
                </div>
                @if ($couponError)
                    <p class="text-xs text-red-500 mt-1.5">{{ $couponError }}</p>
                @endif
                @if ($discount > 0)
                    <p class="text-xs text-green-600 mt-1.5 font-medium">✓ Saved ৳{{ number_format($discount, 2) }}</p>
                @endif
            </div>

            {{-- Order Summary --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <h3 class="text-sm font-bold text-gray-900 mb-4">Order Summary</h3>

                <div class="space-y-2 mb-4 max-h-48 overflow-y-auto">
                    @foreach ($cart as $item)
                        <div class="flex items-center gap-3">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" class="w-10 h-10 rounded-lg object-cover flex-shrink-0 border border-gray-100">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-gray-100 flex-shrink-0"></div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-gray-800 truncate">{{ $item['name'] }}</p>
                                <p class="text-xs text-gray-400">{{ $item['quantity'] }} × ৳{{ number_format($item['price'], 2) }}</p>
                            </div>
                            <span class="text-xs font-bold text-gray-900">
                                ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-gray-100 pt-3 space-y-2 text-sm">
                    <div class="flex justify-between text-gray-500">
                        <span>Subtotal</span>
                        <span>৳{{ number_format($subtotal, 2) }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-green-600">
                            <span>Discount</span>
                            <span>−৳{{ number_format($discount, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-gray-500">
                        <span>Shipping</span>
                        <span class="{{ $shipping == 0 ? 'text-green-600 font-semibold' : '' }}">
                            {{ $shipping == 0 ? 'Free' : '৳' . number_format($shipping, 2) }}
                        </span>
                    </div>
                    <div class="flex justify-between font-bold text-base text-gray-900 pt-2 border-t border-gray-100">
                        <span>Total</span>
                        <span>৳{{ number_format($total, 2) }}</span>
                    </div>
                </div>

                <button wire:click="placeOrder"
                        wire:loading.attr="disabled"
                        class="mt-5 w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-bold py-4 rounded-2xl transition flex items-center justify-center gap-2 text-sm">
                    <span wire:loading.remove>🛒 Place Order</span>
                    <span wire:loading>Processing...</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- top of file, after opening div --}}
    @if(!$cart->isEmpty())
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.trackEvent) {
            window.trackEvent('view_cart', {
                currency: 'BDT',
                value: {{ $total }},
                items: {!! json_encode(collect($cart)->map(fn($i) => ['id' => $i['id'] ?? null, 'name' => $i['name'], 'price' => $i['price'], 'quantity' => $i['quantity']])->values()) !!}
            });
        }
    });
    </script>
    @endif

    {{-- Page Header --}}
    <div class="flex items-end justify-between mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Shopping Cart</h1>
        @if (!$cart->isEmpty())
            <span class="text-sm font-medium text-gray-500 bg-white px-3 py-1 rounded-full shadow-sm border border-gray-100">
                {{ count($cart) }} Item(s)
            </span>
        @endif
    </div>

    @if ($cart->isEmpty())
        {{-- Empty State --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-12 sm:p-20 text-center flex flex-col items-center justify-center min-h-[50vh]">
            <div class="w-24 h-24 bg-primary-50 rounded-full flex items-center justify-center mb-6">
                <svg class="w-12 h-12 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h2 class="text-2xl font-extrabold text-gray-800 mb-2 tracking-tight">Your cart is empty</h2>
            <p class="text-gray-500 mb-8 max-w-md mx-auto">Looks like you haven't added anything to your cart yet. Let's find some amazing products for you.</p>
            <a href="{{ route('shop') }}"
               class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold px-8 py-3.5 rounded-full shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-0.5">
                Start Shopping
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Cart Items --}}
            <div class="lg:col-span-2 space-y-4">
                @foreach ($cart as $key => $item)
                    <div class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 flex gap-4 sm:gap-6 relative">

                        {{-- Image --}}
                        <a href="{{ route('product.detail', $item['slug']) }}"
                           class="flex-shrink-0 w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-gray-50 border border-gray-100 block relative">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-300">
                                    <svg class="w-8 h-8 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/>
                                    </svg>
                                </div>
                            @endif
                        </a>

                        {{-- Info --}}
                        <div class="flex flex-col justify-between flex-1 min-w-0 py-0.5">
                            <div class="flex justify-between items-start gap-4">
                                <div>
                                    <a href="{{ route('product.detail', $item['slug']) }}"
                                       class="text-base font-bold text-gray-800 hover:text-primary-600 transition-colors line-clamp-2 leading-tight pr-6">
                                        {{ $item['name'] }}
                                    </a>
                                    @if ($item['variant'])
                                        <p class="text-xs font-medium text-primary-600 bg-primary-50 inline-block px-2 py-0.5 rounded-md mt-2">{{ $item['variant'] }}</p>
                                    @endif
                                </div>
                                {{-- Remove Button (Mobile top-right or desktop inline) --}}
                                <button wire:click="remove('{{ $key }}')"
                                        class="absolute top-4 right-4 sm:relative sm:top-0 sm:right-0 text-gray-300 hover:text-red-500 transition-colors p-1"
                                        title="Remove item">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="flex flex-wrap items-end justify-between gap-4 mt-4">
                                {{-- Price --}}
                                <div>
                                    <p class="text-xs text-gray-400 mb-0.5">Price</p>
                                    <p class="text-sm font-bold text-gray-900">৳{{ number_format($item['price'], 2) }}</p>
                                </div>

                                {{-- Qty Controls --}}
                                <div>
                                    <p class="text-xs text-gray-400 mb-0.5 text-center">Qty</p>
                                    <div class="flex items-center bg-gray-50 border border-gray-200 rounded-lg p-0.5">
                                        <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] - 1 }})"
                                                class="w-7 h-7 rounded-md flex items-center justify-center text-gray-500 hover:bg-white hover:text-primary-600 hover:shadow-sm transition font-medium">
                                            −
                                        </button>
                                        <span class="w-8 text-center text-sm font-bold text-gray-800">{{ $item['quantity'] }}</span>
                                        <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] + 1 }})"
                                                class="w-7 h-7 rounded-md flex items-center justify-center text-gray-500 hover:bg-white hover:text-primary-600 hover:shadow-sm transition font-medium">
                                            +
                                        </button>
                                    </div>
                                </div>

                                {{-- Subtotal --}}
                                <div class="text-right">
                                    <p class="text-xs text-gray-400 mb-0.5">Total</p>
                                    <span class="text-lg font-extrabold text-primary-600">
                                        ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Continue Shopping --}}
                <div class="pt-4">
                    <a href="{{ route('shop') }}"
                       class="inline-flex items-center gap-2 text-sm font-bold text-gray-500 hover:text-primary-600 transition group">
                        <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Continue Shopping
                    </a>
                </div>
            </div>

            {{-- Order Summary Sidebar --}}
            <div class="space-y-6">

                {{-- Coupon --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                    <h3 class="text-base font-extrabold text-gray-900 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                        Coupon Code
                    </h3>

                    @if ($appliedCoupon)
                        <div class="flex items-center justify-between bg-green-50 border border-green-200 rounded-xl px-4 py-3">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                <span class="text-sm font-bold text-green-700 uppercase tracking-wide">{{ $appliedCoupon }}</span>
                            </div>
                            <button wire:click="removeCoupon" class="text-red-400 hover:text-red-600 text-xs font-bold uppercase tracking-wider transition">Remove</button>
                        </div>
                        <p class="text-xs text-green-600 mt-2 font-medium">{{ $couponSuccess }}</p>
                    @else
                        <div class="flex gap-2">
                            <input type="text" wire:model="couponCode"
                                   placeholder="Enter code..."
                                   class="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase transition placeholder-gray-400 font-medium">
                            <button wire:click="applyCoupon"
                                    class="bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition shadow-sm">
                                Apply
                            </button>
                        </div>
                        @if ($couponError)
                            <p class="text-xs text-red-500 mt-2 font-medium">{{ $couponError }}</p>
                        @endif
                    @endif
                </div>

                {{-- Summary --}}
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                    <h3 class="text-base font-extrabold text-gray-900 mb-5">Order Summary</h3>

                    <div class="space-y-4 text-sm">
                        <div class="flex justify-between text-gray-500 font-medium">
                            <span>Subtotal</span>
                            <span class="text-gray-900 font-bold">৳{{ number_format($subtotal, 2) }}</span>
                        </div>

                        @if ($discount > 0)
                            <div class="flex justify-between text-green-600 font-medium">
                                <span>Discount</span>
                                <span class="font-bold">−৳{{ number_format($discount, 2) }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-500 font-medium">
                            <span>Shipping</span>
                            @if ($shipping === 0)
                                <span class="text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded">Free</span>
                            @else
                                <span class="text-gray-900 font-bold">৳{{ number_format($shipping, 2) }}</span>
                            @endif
                        </div>

                        @if ($shipping > 0)
                            <div class="bg-primary-50 rounded-lg p-3 mt-2 border border-primary-100">
                                <p class="text-xs text-primary-700 font-medium flex items-start gap-1.5">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Add <span class="font-bold">৳{{ number_format(999 - $subtotal, 2) }}</span> more to your cart to get free shipping!
                                </p>
                            </div>
                        @endif

                        <div class="border-t border-gray-100 pt-4 mt-4 flex justify-between items-center">
                            <span class="text-base font-bold text-gray-900">Total</span>
                            <span class="text-xl font-extrabold text-primary-600 tracking-tight">৳{{ number_format($total, 2) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('checkout') }}"
                        onclick="if(window.trackEvent){ window.trackEvent('begin_checkout', { value: {{ $total }}, currency: 'BDT', num_items: {{ count($cart) }} }); }"
                        class="mt-6 w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-4 rounded-full transition-all duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-0.5 text-base">
                            Proceed to Checkout
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    {{-- Security & Payment Indicators --}}
                    <div class="mt-6 text-center">
                        <div class="flex items-center justify-center gap-1.5 text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Secure Checkout
                        </div>
                        <div class="flex items-center justify-center gap-2 flex-wrap opacity-60">
                            @foreach(['bKash', 'Nagad', 'Card', 'COD'] as $method)
                                <span class="text-[10px] font-bold bg-gray-100 text-gray-600 px-2 py-1 rounded border border-gray-200">{{ $method }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

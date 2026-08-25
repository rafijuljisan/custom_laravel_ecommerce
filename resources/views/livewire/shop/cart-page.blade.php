<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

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

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Your Cart</h1>
        @if (!$cart->isEmpty())
            <span class="text-xs font-semibold text-gray-500">{{ count($cart) }} item{{ count($cart) !== 1 ? 's' : '' }}</span>
        @endif
    </div>

    @if ($cart->isEmpty())
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border border-gray-100 p-12 sm:p-16 text-center flex flex-col items-center justify-center min-h-[40vh]">
            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mb-5">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h2 class="text-lg font-bold text-gray-800 mb-1.5">Your cart is empty</h2>
            <p class="text-sm text-gray-500 mb-6 max-w-sm mx-auto">Browse our products and find something you'll love.</p>
            <a href="{{ route('shop') }}"
               class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm px-6 py-2.5 rounded-full transition">
                Start Shopping
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Cart Items --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-100">
                    @foreach ($cart as $key => $item)
                        <div class="p-4 sm:p-5 flex gap-4 relative">

                            {{-- Image --}}
                            <a href="{{ route('product.detail', $item['slug']) }}"
                               class="flex-shrink-0 w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden bg-gray-50 border border-gray-100 block">
                                @if ($item['image'])
                                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/>
                                        </svg>
                                    </div>
                                @endif
                            </a>

                            {{-- Info --}}
                            <div class="flex-1 min-w-0 flex flex-col justify-between">
                                <div class="pr-7">
                                    <a href="{{ route('product.detail', $item['slug']) }}"
                                       class="text-sm font-bold text-gray-900 hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
                                        {{ $item['name'] }}
                                    </a>
                                    @if ($item['variant'])
                                        <span class="inline-block text-[11px] font-semibold text-primary-600 bg-primary-50 px-1.5 py-0.5 rounded mt-1.5">{{ $item['variant'] }}</span>
                                    @endif
                                    <p class="text-xs text-gray-400 mt-1">৳{{ number_format($item['price'], 2) }} each</p>
                                </div>

                                <div class="flex items-center justify-between mt-3">
                                    {{-- Qty --}}
                                    <div class="flex items-center bg-gray-50 border border-gray-200 rounded-lg">
                                        <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] - 1 }})"
                                                class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-primary-600 transition text-sm font-medium">−</button>
                                        <span class="w-7 text-center text-sm font-bold text-gray-800">{{ $item['quantity'] }}</span>
                                        <button wire:click="updateQty('{{ $key }}', {{ $item['quantity'] + 1 }})"
                                                class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-primary-600 transition text-sm font-medium">+</button>
                                    </div>

                                    {{-- Line total --}}
                                    <span class="text-sm font-extrabold text-gray-900">
                                        ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                                    </span>
                                </div>
                            </div>

                            {{-- Remove --}}
                            <button wire:click="remove('{{ $key }}')"
                                    class="absolute top-4 right-4 text-gray-300 hover:text-red-500 transition-colors"
                                    title="Remove item">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('shop') }}"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-500 hover:text-primary-600 transition mt-4">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Continue Shopping
                </a>
            </div>

            {{-- Summary Sidebar --}}
            <div class="lg:sticky lg:top-24 lg:self-start">
                <div class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6">

                    {{-- Coupon --}}
                    @if ($appliedCoupon)
                        <div class="flex items-center justify-between bg-green-50 border border-green-200 rounded-xl px-3.5 py-2.5 mb-5">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-green-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                <span class="text-xs font-bold text-green-700">{{ $appliedCoupon }}</span>
                            </div>
                            <button wire:click="removeCoupon" class="text-red-400 hover:text-red-600 text-[11px] font-bold uppercase">Remove</button>
                        </div>
                    @else
                        <div x-data="{ showCoupon: false }" class="mb-5">
                            <button type="button" @click="showCoupon = !showCoupon"
                                    class="flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition">
                                <span x-text="showCoupon ? 'Hide coupon code' : 'Have a coupon code?'"></span>
                                <svg class="w-3 h-3 transition-transform duration-200" :class="showCoupon && 'rotate-180'"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="showCoupon" x-transition.duration.150ms class="flex gap-2 mt-2.5" style="display: none;">
                                <input type="text" wire:model="couponCode"
                                       placeholder="Coupon code"
                                       class="flex-1 rounded-xl border border-gray-200 px-3.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase font-medium">
                                <button wire:click="applyCoupon"
                                        class="bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold px-4 py-2 rounded-xl transition shrink-0">
                                    Apply
                                </button>
                            </div>

                            @if ($couponError)
                                <p class="text-xs text-red-500 mt-2 font-medium">{{ $couponError }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Totals --}}
                    <div class="space-y-2.5 text-sm border-t border-gray-100 pt-4">
                        <div class="flex justify-between text-gray-500">
                            <span>Subtotal</span>
                            <span class="text-gray-900 font-semibold">৳{{ number_format($subtotal, 2) }}</span>
                        </div>

                        @if ($discount > 0)
                            <div class="flex justify-between text-green-600">
                                <span>Discount</span>
                                <span class="font-semibold">−৳{{ number_format($discount, 2) }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-500">
                            <span>Shipping</span>
                            @if ($shipping === 0)
                                <span class="text-green-600 font-semibold">Free</span>
                            @else
                                <span class="text-gray-900 font-semibold">৳{{ number_format($shipping, 2) }}</span>
                            @endif
                        </div>

                        @if ($shipping > 0)
                            <p class="text-xs text-primary-700 bg-primary-50 rounded-lg px-3 py-2 mt-1">
                                Add <span class="font-bold">৳{{ number_format(999 - $subtotal, 2) }}</span> more for free shipping
                            </p>
                        @endif

                        <div class="flex justify-between items-center pt-3 mt-1 border-t border-gray-100">
                            <span class="text-sm font-bold text-gray-900">Total</span>
                            <span class="text-xl font-extrabold text-primary-600">৳{{ number_format($total, 2) }}</span>
                        </div>
                    </div>

                    <a href="{{ route('checkout') }}"
                        onclick="if(window.trackEvent){ window.trackEvent('begin_checkout', { value: {{ $total }}, currency: 'BDT', num_items: {{ count($cart) }} }); }"
                        class="mt-5 w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3.5 rounded-full transition shadow-sm text-sm">
                            অর্ডার করুন
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <div class="flex items-center justify-center gap-1.5 flex-wrap mt-4 opacity-60">
                        @foreach(['bKash', 'Nagad', 'Card', 'COD'] as $method)
                            <span class="text-[10px] font-bold bg-gray-100 text-gray-600 px-2 py-0.5 rounded">{{ $method }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

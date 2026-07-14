<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

    {{-- Layer 6: Honeypot --}}
    <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
        <label for="hp_website">Website</label>
        <input type="text" id="hp_website" wire:model="hp_website" tabindex="-1" autocomplete="off">
    </div>

    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Checkout</h1>
        <p class="text-sm text-gray-500 mt-1">Just a few details and your order is on its way.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- ============================================================
             Left: form — 3 cols
        ============================================================ --}}
        <div class="lg:col-span-3 space-y-5">

            {{-- Contact + Shipping combined --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sm:p-6">
                <h2 class="text-sm font-bold text-gray-900 mb-4">Your Details</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-3.5 contents sm:block">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="customer_name"
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                            @error('customer_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        @if($fieldPhoneVisible)
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Phone @if($fieldPhoneRequired)<span class="text-red-500">*</span>@endif</label>
                            <input type="text" wire:model="customer_phone" placeholder="01XXXXXXXXX"
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                            @error('customer_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        @endif
                    </div>

                    @if($fieldEmailVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Email @if($fieldEmailRequired)<span class="text-red-500">*</span>@else<span class="text-gray-400 font-normal">(optional)</span>@endif</label>
                        <input type="email" wire:model="customer_email"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                        @error('customer_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldAddressVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Address @if($fieldAddressRequired)<span class="text-red-500">*</span>@endif</label>
                        <textarea wire:model="shipping_address" rows="2" placeholder="House, Road, Area..."
                                  class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white resize-none"></textarea>
                        @error('shipping_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldCityVisible)
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">City @if($fieldCityRequired)<span class="text-red-500">*</span>@endif</label>
                        <input type="text" wire:model="city"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                        @error('city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldPostalVisible)
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Postal Code <span class="text-gray-400 font-normal">(optional)</span></label>
                        <input type="text" wire:model="postal_code"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                    </div>
                    @endif

                    @if($fieldNotesVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Order Notes <span class="text-gray-400 font-normal">(optional)</span></label>
                        <textarea wire:model="notes" rows="2" placeholder="Any special instructions..."
                                  class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white resize-none"></textarea>
                    </div>
                    @endif
                </div>

                @if($fieldPhoneVisible)
                <p class="text-xs text-amber-600 font-medium mt-3 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.948V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 7V5z"/>
                    </svg>
                    আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।
                </p>
                @endif
            </div>

            {{-- Payment --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sm:p-6">
                <h2 class="text-sm font-bold text-gray-900 mb-4">Payment Method</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach([
                        ['cod',   '🚚', 'Cash on Delivery'],
                        ['bkash', '📱', 'bKash'],
                        ['nagad', '💳', 'Nagad'],
                        ['card',  '💳', 'Card'],
                    ] as [$value, $icon, $label])
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="payment_method" value="{{ $value }}" class="sr-only">
                            <div class="border-2 rounded-xl px-3 py-3 text-center transition-all
                                        {{ $payment_method === $value
                                            ? 'border-primary-600 bg-primary-50'
                                            : 'border-gray-100 hover:border-gray-200' }}">
                                <span class="text-lg block mb-1">{{ $icon }}</span>
                                <span class="text-[11px] font-bold leading-tight block {{ $payment_method === $value ? 'text-primary-700' : 'text-gray-600' }}">{{ $label }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ============================================================
             Right: summary — 2 cols, sticky
        ============================================================ --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sm:p-6 lg:sticky lg:top-24">

                <h2 class="text-sm font-bold text-gray-900 mb-4">Order Summary</h2>

                {{-- Cart items — compact --}}
                <div class="space-y-2 mb-4 max-h-40 overflow-y-auto pr-1 sidebar-scroll">
                    @foreach ($cart as $item)
                        <div class="flex items-center gap-2.5">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" class="w-9 h-9 rounded-lg object-cover flex-shrink-0 border border-gray-100">
                            @else
                                <div class="w-9 h-9 rounded-lg bg-gray-100 flex-shrink-0"></div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-800 truncate">{{ $item['name'] }}</p>
                                <p class="text-[10px] text-gray-400">{{ $item['quantity'] }} × ৳{{ number_format($item['price'], 2) }}</p>
                            </div>
                            <span class="text-xs font-bold text-gray-900 shrink-0">৳{{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Coupon — inline, compact --}}
                <div class="flex gap-2 mb-4">
                    <input type="text" wire:model="coupon_code" placeholder="Coupon code"
                           class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase font-medium">
                    <button wire:click="applyCoupon"
                            class="bg-gray-900 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-gray-800 transition shrink-0">
                        Apply
                    </button>
                </div>
                @if ($couponError)
                    <p class="text-xs text-red-500 -mt-2.5 mb-4 font-medium">{{ $couponError }}</p>
                @endif
                @if ($discount > 0)
                    <div class="flex items-center gap-1.5 -mt-2.5 mb-4 bg-green-50 text-green-700 px-3 py-1.5 rounded-lg text-xs font-bold">
                        ✓ Saved ৳{{ number_format($discount, 2) }}
                    </div>
                @endif

                {{-- Delivery zone — compact pills, right where the decision happens --}}
                @if($fieldZoneVisible && $zones->isNotEmpty())
                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-500 mb-2">Delivery Area @if($fieldZoneRequired)<span class="text-red-500">*</span>@endif</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($zones as $zone)
                            <button type="button" wire:click="$set('selectedZoneId', {{ $zone->id }})"
                                    class="text-left border-2 rounded-xl px-3 py-2.5 transition-all
                                        {{ (int)$selectedZoneId === $zone->id
                                            ? 'border-primary-600 bg-primary-50'
                                            : 'border-gray-100 hover:border-gray-200' }}">
                                <p class="text-xs font-bold {{ (int)$selectedZoneId === $zone->id ? 'text-primary-700' : 'text-gray-700' }}">
                                    {{ $zone->name }}
                                </p>
                                <p class="text-[10px] text-gray-400 mt-0.5">
                                    @if ($zone->per_kg_charge > 0)
                                        ৳{{ number_format($zone->base_charge, 0) }} + ৳{{ number_format($zone->per_kg_charge, 0) }}/kg
                                    @else
                                        ৳{{ number_format($zone->base_charge, 0) }} flat
                                    @endif
                                </p>
                            </button>
                        @endforeach
                    </div>
                    @error('selectedZoneId') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>
                @endif

                {{-- Weight — inline, collapsed by default feel --}}
                @if($fieldWeightVisible)
                <div class="flex items-center justify-between mb-4 text-xs">
                    <label class="font-semibold text-gray-500">Package Weight</label>
                    <div class="flex items-center gap-1.5">
                        <input type="number" wire:model.live="weightKg" min="0" step="0.1"
                               class="w-16 rounded-lg border border-gray-200 px-2 py-1.5 text-xs text-center focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <span class="text-gray-400">kg</span>
                    </div>
                </div>
                @endif

                {{-- Totals --}}
                <div class="border-t border-gray-100 pt-3 space-y-2 text-sm">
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
                        @if ($shippingCharge == 0)
                            <span class="text-green-600 font-semibold">Free</span>
                        @else
                            <span class="text-gray-900 font-semibold">৳{{ number_format($shippingCharge, 2) }}</span>
                        @endif
                    </div>
                    <div class="flex justify-between items-center pt-2.5 mt-1 border-t border-gray-100">
                        <span class="text-sm font-bold text-gray-900">Total</span>
                        <span class="text-lg font-extrabold text-primary-600">৳{{ number_format($total, 2) }}</span>
                    </div>
                </div>

                {{-- Place order --}}
                <button wire:click="placeOrder"
                        wire:loading.attr="disabled"
                        class="mt-5 w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-70 text-white font-bold py-3.5 rounded-full transition shadow-sm flex items-center justify-center gap-2 text-sm">
                    <span wire:loading.remove class="flex items-center gap-2">
                        Place Order Securely
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </span>
                    <span wire:loading class="flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Processing...
                    </span>
                </button>

                <p class="text-center text-[10px] text-gray-400 mt-3">
                    🔒 Your data is encrypted and secure.
                </p>
            </div>
        </div>
    </div>
</div>

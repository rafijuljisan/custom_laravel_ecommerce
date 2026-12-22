<div id="checkout-root" class="ocean-page max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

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
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">আপনার নাম <span class="text-red-500">*</span></label>
                            <input type="text" wire:model.live.debounce.700ms="customer_name" wire:blur="captureLead" placeholder="আপনার পূর্ণ নাম লিখুন"
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                            @error('customer_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        @if($fieldPhoneVisible)
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">মোবাইল নম্বর @if($fieldPhoneRequired)<span class="text-red-500">*</span>@endif</label>
                            <input type="text" inputmode="tel" wire:model.live.debounce.500ms="customer_phone" wire:blur="captureLead" placeholder="০১XXXXXXXXX"
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                            @error('customer_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        @endif
                    </div>

                    @if($fieldEmailVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Email @if($fieldEmailRequired)<span class="text-red-500">*</span>@else<span class="text-gray-400 font-normal">(optional)</span>@endif</label>
                        <input type="email" wire:model.live.debounce.700ms="customer_email" wire:blur="captureLead"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                        @error('customer_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldAddressVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">বিস্তারিত ঠিকানা @if($fieldAddressRequired)<span class="text-red-500">*</span>@endif</label>
                        <textarea wire:model.live.debounce.700ms="shipping_address" wire:blur="captureLead" rows="2" placeholder="বাড়ি নং, রোড, এলাকা...থানা, জেলা"
                                  class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white resize-none"></textarea>
                        @error('shipping_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldCityVisible)
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">জেলা @if($fieldCityRequired)<span class="text-red-500">*</span>@endif</label>
                        <input type="text" wire:model.live.debounce.700ms="city" wire:blur="captureLead" placeholder="যেমনঃ ঢাকা"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
                        @error('city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endif

                    @if($fieldPostalVisible)
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">থানা <span class="text-gray-400 font-normal">(ঐচ্ছিক)</span></label>
                        <input type="text" wire:model="postal_code" placeholder="যেমনঃ ধানমন্ডি"
                               class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white">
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

                {{-- Cart items — with qty controls + remove, like order review sample --}}
                <div class="space-y-3 mb-4 max-h-64 overflow-y-auto pr-1 sidebar-scroll">
                    @foreach ($cart as $key => $item)
                        <div class="flex items-center gap-2.5 relative pr-6" wire:key="checkout-cart-{{ $key }}">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" class="w-11 h-11 rounded-lg object-cover flex-shrink-0 border border-gray-100">
                            @else
                                <div class="w-11 h-11 rounded-lg bg-gray-100 flex-shrink-0"></div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-800 truncate">{{ $item['name'] }}</p>
                                @if ($item['variant'])
                                    <span class="inline-block text-[10px] font-semibold text-primary-600 bg-primary-50 px-1.5 py-0.5 rounded mt-1">{{ $item['variant'] }}</span>
                                @endif
                                <div class="flex items-center justify-between mt-1.5">
                                    <div class="flex items-center bg-gray-50 border border-gray-200 rounded-lg">
                                        <button type="button" wire:click="decrementQty('{{ $key }}')"
                                                wire:loading.attr="disabled"
                                                class="w-6 h-6 flex items-center justify-center text-gray-500 hover:text-primary-600 transition text-sm font-bold leading-none">−</button>
                                        <span class="w-6 text-center text-xs font-bold text-gray-800">{{ $item['quantity'] }}</span>
                                        <button type="button" wire:click="incrementQty('{{ $key }}')"
                                                wire:loading.attr="disabled"
                                                class="w-6 h-6 flex items-center justify-center text-gray-500 hover:text-primary-600 transition text-sm font-bold leading-none">+</button>
                                    </div>
                                    <span class="text-xs font-extrabold text-gray-900 shrink-0">
                                        ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                                    </span>
                                </div>
                            </div>

                            {{-- Remove --}}
                            <button type="button" wire:click="removeItem('{{ $key }}')"
                                    wire:loading.attr="disabled"
                                    class="absolute top-0 right-0 w-5 h-5 flex items-center justify-center bg-red-500 hover:bg-red-600 text-white rounded transition shrink-0"
                                    title="Remove item">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>

                {{-- Coupon — collapsed by default --}}
                <div x-data="{ showCoupon: {{ $discount > 0 ? 'true' : 'false' }} }" class="mb-4">
                    <button type="button" @click="showCoupon = !showCoupon"
                            class="flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition">
                        <span x-text="showCoupon ? 'Hide coupon code' : 'Have a coupon code?'"></span>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="showCoupon && 'rotate-180'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="showCoupon" x-transition.duration.150ms class="flex gap-2 mt-2.5" style="display: none;">
                        <input type="text" wire:model="coupon_code" placeholder="Coupon code"
                               class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase font-medium">
                        <button wire:click="applyCoupon"
                                class="bg-gray-900 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-gray-800 transition shrink-0">
                            Apply
                        </button>
                    </div>

                    @if ($couponError)
                        <p class="text-xs text-red-500 mt-2 font-medium">{{ $couponError }}</p>
                    @endif
                    @if ($discount > 0)
                        <div class="flex items-center gap-1.5 mt-2 bg-green-50 text-green-700 px-3 py-1.5 rounded-lg text-xs font-bold">
                            ✓ Saved ৳{{ number_format($discount, 2) }}
                        </div>
                    @endif
                </div>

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
                                <p class="text-[10px] {{ $freeShippingActive ? 'text-green-600 font-bold' : 'text-gray-400' }} mt-0.5">
                                    @if ($freeShippingActive)
                                        Free shipping
                                    @elseif ($zone->per_kg_charge > 0)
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

                {{-- Order notes — moved here to match order review layout --}}
                @if($fieldNotesVisible)
                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-500 mb-1.5">Special notes <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea wire:model="notes" rows="2" placeholder="Any special instructions..."
                              class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-gray-50 focus:bg-white resize-none"></textarea>
                </div>
                @endif

                {{-- Terms agreement --}}
                <div class="mb-4">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" wire:model="agree_terms"
                               class="mt-0.5 w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">
                        <span class="text-xs text-gray-500 leading-relaxed">
                            I have read and agree to the
                            <a href="#" target="_blank" class="text-primary-600 font-semibold hover:underline">Terms and Conditions</a>,
                            <a href="#" target="_blank" class="text-primary-600 font-semibold hover:underline">Privacy Policy</a>
                            &amp;
                            <a href="#" target="_blank" class="text-primary-600 font-semibold hover:underline">Refund and Return Policy</a>.
                        </span>
                    </label>
                    @error('agree_terms') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>

                {{-- Announcement scroller --}}
                <x-shop.scroller placement="checkout" size="lg" class="mt-5" />

                {{-- Place order --}}
                <button wire:click="placeOrder"
                        wire:loading.attr="disabled"
                        class="mt-5 w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-70 text-white font-bold py-3.5 rounded-full transition shadow-sm flex items-center justify-center gap-2 text-sm">
                    <span wire:loading.remove class="flex items-center gap-2">
                        অর্ডার কনফার্ম করুন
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

    <x-shop.repeat-order-popup :popup="$repeatOrderPopup" />

    @if($showCustomerConflictModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" wire:click="cancelCustomerConflict"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-sm font-bold text-gray-900 mb-2">We found a matching account</h3>
            <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                Your phone number is linked to an account using the email
                <span class="font-semibold text-gray-700">{{ $conflictMaskedEmail }}</span>.
                How would you like to continue?
            </p>
            <div class="space-y-2">
                <button wire:click="chooseCustomerExistingEmail" wire:loading.attr="disabled"
                        class="w-full bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold py-2.5 rounded-xl transition">
                    Continue with that account
                </button>
                <button wire:click="chooseCustomerCreateNew" wire:loading.attr="disabled"
                        class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold py-2.5 rounded-xl transition">
                    Use a separate account
                </button>
                <button wire:click="cancelCustomerConflict"
                        class="w-full text-gray-400 text-xs font-medium py-1">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Page-leave lead save (Livewire already saves while typing) --}}
    <script>
    window.IC_CONFIGS = window.IC_CONFIGS || [];
    window.IC_CONFIGS.push({
        id: 'checkout',
        url: @js(route('track.incomplete')),
        source: 'checkout',
        liveSave: false,
        scope: '#checkout-root',
        fields: {
            name: 'customer_name', phone: 'customer_phone', email: 'customer_email',
            address: 'shipping_address', city: 'city', postal_code: 'postal_code'
        }
    });
    </script>
    <script src="{{ asset('js/incomplete-capture.js') }}" defer></script>
</div>

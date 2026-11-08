<div id="quick-checkout-root" class="ocean-page flex flex-col h-full">

    {{-- Header --}}
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
        <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
            <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
            </svg>
            Quick Checkout
        </h3>
        <button @click="quickCheckoutOpen = false" class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto sidebar-scroll px-5 py-4">

        {{-- Cart items --}}
        @if (count($cart) === 0)
            <div class="text-center py-10">
                <p class="text-sm text-gray-400 font-medium">Your cart is empty.</p>
                <a href="{{ route('shop') }}" class="inline-block mt-3 text-sm font-bold text-primary-600 hover:text-primary-700">Continue Shopping →</a>
            </div>
        @else
            <div class="space-y-3 mb-5">
                @foreach ($cart as $item)
                    <div class="flex items-center gap-3 bg-gray-50/60 p-2.5 rounded-xl" wire:key="quick-cart-{{ $item['key'] }}">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" class="w-11 h-11 rounded-lg object-cover flex-shrink-0 border border-gray-200/60 bg-white">
                        @else
                            <div class="w-11 h-11 rounded-lg bg-gray-100 flex-shrink-0 border border-gray-200/60"></div>
                        @endif

                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-gray-800 truncate">{{ $item['name'] }}</p>
                                <button wire:click="removeItem('{{ $item['key'] }}')"
                                        wire:loading.attr="disabled"
                                        class="text-gray-300 hover:text-red-500 transition shrink-0 p-0.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="flex items-center justify-between mt-1.5">
                                {{-- Quantity stepper --}}
                                <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded-lg px-1">
                                    <button type="button"
                                            wire:click="decrementQty('{{ $item['key'] }}')"
                                            wire:loading.attr="disabled"
                                            class="w-5 h-5 flex items-center justify-center text-gray-500 hover:text-primary-600 font-bold text-sm leading-none">
                                        −
                                    </button>
                                    <span class="text-xs font-bold text-gray-800 w-5 text-center">{{ $item['quantity'] }}</span>
                                    <button type="button"
                                            wire:click="incrementQty('{{ $item['key'] }}')"
                                            wire:loading.attr="disabled"
                                            class="w-5 h-5 flex items-center justify-center text-gray-500 hover:text-primary-600 font-bold text-sm leading-none">
                                        +
                                    </button>
                                </div>

                                <span class="text-xs font-extrabold text-gray-900 shrink-0">
                                    ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Totals --}}
            <div class="border-t border-gray-100 pt-3 space-y-2 text-sm mb-5">
                <div class="flex justify-between text-gray-500 font-medium">
                    <span>Subtotal</span>
                    <span class="text-gray-900 font-bold">৳{{ number_format($subtotal, 2) }}</span>
                </div>
                <div class="flex justify-between text-gray-500 font-medium">
                    <span>Shipping</span>
                    @if ($shippingCharge == 0)
                        <span class="text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded">Free</span>
                    @else
                        <span class="text-gray-900 font-bold">৳{{ number_format($shippingCharge, 2) }}</span>
                    @endif
                </div>
                <div class="flex justify-between items-center pt-3 mt-1 border-t border-gray-100">
                    <span class="font-bold text-gray-900">Total</span>
                    <span class="text-lg font-extrabold text-primary-600">৳{{ number_format($total, 2) }}</span>
                </div>
            </div>

            {{-- Quick order form --}}
            <form wire:submit.prevent="placeQuickOrder" class="space-y-4">
                {{-- Layer 6: Honeypot — invisible to real users, bots often auto-fill it --}}
                <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
                    <label for="hp_website_quick">Website</label>
                    <input type="text" id="hp_website_quick" wire:model="hp_website" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-1.5">আপনার নাম *</label>
                    <input type="text" wire:model.live.debounce.700ms="customer_name" wire:blur="captureLead" placeholder="আপনার পূর্ণ নাম লিখুন"
                           class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50/50 focus:bg-white transition">
                    @error('customer_name') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-1.5">মোবাইল নম্বর *</label>
                    <input type="text" inputmode="tel" wire:model.live.debounce.500ms="customer_phone" wire:blur="captureLead" placeholder="০১XXXXXXXXX"
                           class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50/50 focus:bg-white transition">
                    @error('customer_phone') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                    <p class="text-[11px] text-amber-600 font-semibold mt-1.5">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>
                </div>

                <div>
                    <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-1.5">বিস্তারিত ঠিকানা *</label>
                    <textarea wire:model.live.debounce.700ms="shipping_address" wire:blur="captureLead" rows="2" placeholder="বাড়ি নং, রোড, এলাকা...থানা, জেলা"
                              class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50/50 focus:bg-white transition resize-none"></textarea>
                    @error('shipping_address') <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                @if ($zones->count() > 0)
                <div>
                    <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-1.5">ডেলিভারি জোন</label>
                    <select wire:model.live="selectedZoneId"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50/50 focus:bg-white transition">
                        @foreach ($zones as $zone)
                            <option value="{{ $zone->id }}">
                                {{ $zone->name }} — {{ $freeShippingActive ? 'Free' : '৳' . number_format($zone->base_charge, 0) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="placeQuickOrder"
                        class="w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-full transition shadow-md flex items-center justify-center gap-2 text-sm">
                    <span wire:loading.remove wire:target="placeQuickOrder">অর্ডার কনফার্ম করুন</span>
                    <span wire:loading wire:target="placeQuickOrder" class="flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Processing...
                    </span>
                </button>

                @if ((bool) (int) \App\Models\Setting::get('full_checkout_enabled', '1'))
                    <p class="text-center text-[11px] text-gray-400 pt-1">
                        Prefer the full form? <a href="{{ route('checkout') }}" class="font-bold text-primary-600 hover:text-primary-700">Go to full checkout →</a>
                    </p>
                @endif
            </form>
        @endif
    </div>

    @if($showCustomerConflictModal)
    <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" wire:click="cancelCustomerConflict"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-sm font-bold text-gray-900 mb-2">We found a matching account</h3>
            <p class="text-xs text-gray-500 mb-5 leading-relaxed">
                This phone number is linked to an account using the email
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
        id: 'quick-checkout',
        url: @js(route('track.incomplete')),
        source: 'quick_checkout',
        liveSave: false,
        scope: '#quick-checkout-root',
        fields: { name: 'customer_name', phone: 'customer_phone', address: 'shipping_address' }
    });
    </script>
    <script src="{{ asset('js/incomplete-capture.js') }}" defer></script>
</div>

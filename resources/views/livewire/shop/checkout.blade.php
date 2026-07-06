<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

    {{-- Layer 6: Honeypot — invisible to real users, bots often auto-fill it --}}
    <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
        <label for="hp_website">Website</label>
        <input type="text" id="hp_website" wire:model="hp_website" tabindex="-1" autocomplete="off">
    </div>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Checkout</h1>
        <p class="text-sm text-gray-500 mt-2">Please complete your details below to finalize your order.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- ============================================================
             Left column: form steps
        ============================================================ --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Step 1 — Contact Info --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-extrabold text-gray-900 mb-6 flex items-center gap-3">
                    <span class="w-7 h-7 bg-primary-600 text-white rounded-full flex items-center justify-center text-xs font-bold shadow-sm">1</span>
                    Contact Information
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_name"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white">
                        @error('customer_name') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    @if($fieldEmailVisible)
                    <div>
                        <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Email Address @if($fieldEmailRequired)<span class="text-red-500">*</span>@endif</label>
                        <input type="email" wire:model="customer_email"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white">
                        @error('customer_email') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    @if($fieldPhoneVisible)
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Phone Number @if($fieldPhoneRequired)<span class="text-red-500">*</span>@endif</label>
                        <input type="text" wire:model="customer_phone" placeholder="+880..."
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white">
                        @error('customer_phone') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                        <p class="text-xs text-amber-600 font-semibold mt-2 flex items-start gap-1.5">
                            <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-1.414 1.414A9 9 0 105.636 18.364m12.728 0L18.364 5.636M5.636 5.636L18.364 18.364"/>
                            </svg>
                            আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।
                        </p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Step 2 — Shipping Address --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-extrabold text-gray-900 mb-6 flex items-center gap-3">
                    <span class="w-7 h-7 bg-primary-600 text-white rounded-full flex items-center justify-center text-xs font-bold shadow-sm">2</span>
                    Shipping Address
                </h2>
                <div class="space-y-5">
                    @if($fieldAddressVisible)
                    <div>
                        <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Full Address @if($fieldAddressRequired)<span class="text-red-500">*</span>@endif</label>
                        <textarea wire:model="shipping_address" rows="3" placeholder="House, Road, Area..."
                                  class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white resize-none"></textarea>
                        @error('shipping_address') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @if($fieldCityVisible)
                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">City @if($fieldCityRequired)<span class="text-red-500">*</span>@endif</label>
                            <input type="text" wire:model="city"
                                   class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white">
                            @error('city') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                        </div>
                        @endif
                        @if($fieldPostalVisible)
                        <div>
                            <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">Postal Code @if($fieldPostalRequired)<span class="text-red-500">*</span>@endif</label>
                            <input type="text" wire:model="postal_code"
                                   class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white">
                        </div>
                        @endif
                    </div>
                    @if($fieldNotesVisible)
                    <div>
                        <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">
                            Order Notes <span class="text-gray-400 font-normal lowercase">(optional)</span>
                        </label>
                        <textarea wire:model="notes" rows="2" placeholder="Any special instructions for delivery..."
                                  class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow bg-gray-50/50 hover:bg-white focus:bg-white resize-none"></textarea>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Step 3 — Shipping Zone --}}
            @if($fieldZoneVisible || $fieldWeightVisible)
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-extrabold text-gray-900 mb-2 flex items-center gap-3">
                    <span class="w-7 h-7 bg-primary-600 text-white rounded-full flex items-center justify-center text-xs font-bold shadow-sm">3</span>
                    Delivery Zone
                </h2>
                <p class="text-xs text-gray-500 mb-6 ml-10">Select your delivery area. Charge is calculated by zone + package weight.</p>

                {{-- Zone radio cards --}}
                @if($fieldZoneVisible)
                <div class="space-y-3 mb-6">
                    @foreach ($zones as $zone)
                        <label class="cursor-pointer block">
                            <input type="radio"
                                   wire:model.live="selectedZoneId"
                                   value="{{ $zone->id }}"
                                   class="sr-only">
                            <div class="flex items-center justify-between border-2 rounded-2xl px-5 py-4 transition-all duration-200
                                        {{ (int)$selectedZoneId === $zone->id
                                            ? 'border-primary-600 bg-primary-50 shadow-sm'
                                            : 'border-gray-100 bg-white hover:border-primary-200' }}">
                                <div class="flex items-center gap-3">
                                    {{-- Custom radio dot --}}
                                    <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center flex-shrink-0
                                                {{ (int)$selectedZoneId === $zone->id ? 'border-primary-600' : 'border-gray-300' }}">
                                        @if ((int)$selectedZoneId === $zone->id)
                                            <div class="w-2.5 h-2.5 rounded-full bg-primary-600"></div>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold {{ (int)$selectedZoneId === $zone->id ? 'text-primary-800' : 'text-gray-800' }}">
                                            {{ $zone->name }}
                                        </p>
                                        @if ($zone->per_kg_charge > 0)
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                ৳{{ number_format($zone->base_charge, 0) }} base + ৳{{ number_format($zone->per_kg_charge, 0) }}/kg
                                            </p>
                                        @else
                                            <p class="text-xs text-gray-500 mt-0.5">৳{{ number_format($zone->base_charge, 0) }} flat rate</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0 ml-4">
                                    @if ($zone->free_above)
                                        <p class="text-[10px] text-green-600 font-bold uppercase tracking-wide">
                                            Free above ৳{{ number_format($zone->free_above, 0) }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
                @endif

                @error('selectedZoneId')
                    <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p>
                @enderror

                {{-- Weight input --}}
                @if($fieldWeightVisible)
                <div class="border-t border-gray-100 pt-5">
                    <label class="block text-xs font-bold tracking-wide text-gray-700 uppercase mb-2">
                        Estimated Package Weight (kg)
                        <span class="text-gray-400 font-normal normal-case ml-1">— used to calculate delivery charge</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="number"
                               wire:model.live="weightKg"
                               min="0" step="0.1"
                               class="w-36 rounded-xl border border-gray-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                        <span class="text-sm text-gray-400 font-medium">kg</span>
                    </div>
                    @error('weightKg') <p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>
                @endif
            </div>
            @endif

            {{-- Step 4 — Payment --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-extrabold text-gray-900 mb-6 flex items-center gap-3">
                    <span class="w-7 h-7 bg-primary-600 text-white rounded-full flex items-center justify-center text-xs font-bold shadow-sm">4</span>
                    Payment Method
                </h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach([
                        ['cod',   '🚚', 'Cash on Delivery'],
                        ['bkash', '📱', 'bKash'],
                        ['nagad', '💳', 'Nagad'],
                        ['card',  '💳', 'Card'],
                    ] as [$value, $icon, $label])
                        <label class="cursor-pointer group">
                            <input type="radio" wire:model="payment_method" value="{{ $value }}" class="sr-only">
                            <div class="border-2 rounded-2xl p-4 text-center transition-all duration-200 h-full flex flex-col items-center justify-center
                                        {{ $payment_method === $value
                                            ? 'border-primary-600 bg-primary-50 shadow-sm'
                                            : 'border-gray-100 bg-white hover:border-primary-200 hover:bg-gray-50' }}">
                                <span class="text-2xl block mb-2">{{ $icon }}</span>
                                <span class="text-xs font-bold {{ $payment_method === $value ? 'text-primary-700' : 'text-gray-600 group-hover:text-gray-900' }}">{{ $label }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ============================================================
             Right column: summary
        ============================================================ --}}
        <div class="space-y-6">

            {{-- Coupon --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h3 class="text-base font-extrabold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                    </svg>
                    Coupon Code
                </h3>
                <div class="flex gap-2">
                    <input type="text" wire:model="coupon_code" placeholder="Enter code..."
                           class="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase transition placeholder-gray-400 font-medium">
                    <button wire:click="applyCoupon"
                            class="bg-gray-900 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition shadow-sm">
                        Apply
                    </button>
                </div>
                @if ($couponError)
                    <p class="text-xs text-red-500 mt-2 font-medium">{{ $couponError }}</p>
                @endif
                @if ($discount > 0)
                    <div class="flex items-center gap-1.5 mt-3 bg-green-50 text-green-700 px-3 py-2 rounded-lg border border-green-100">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <p class="text-xs font-bold uppercase tracking-wide">Saved ৳{{ number_format($discount, 2) }}</p>
                    </div>
                @endif
            </div>

            {{-- Order Summary --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h3 class="text-base font-extrabold text-gray-900 mb-5">Order Summary</h3>

                {{-- Item list --}}
                <div class="space-y-3 mb-5 max-h-56 overflow-y-auto pr-2 sidebar-scroll">
                    @foreach ($cart as $item)
                        <div class="flex items-center gap-3 bg-gray-50/50 p-2 rounded-xl">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" class="w-12 h-12 rounded-lg object-cover flex-shrink-0 border border-gray-200/60 bg-white">
                            @else
                                <div class="w-12 h-12 rounded-lg bg-gray-100 flex-shrink-0 border border-gray-200/60 flex items-center justify-center">
                                    <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-gray-800 truncate">{{ $item['name'] }}</p>
                                <p class="text-[11px] text-gray-500 font-medium mt-0.5">{{ $item['quantity'] }} × ৳{{ number_format($item['price'], 2) }}</p>
                            </div>
                            <span class="text-xs font-extrabold text-gray-900 shrink-0">
                                ৳{{ number_format($item['price'] * $item['quantity'], 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Totals --}}
                <div class="border-t border-gray-100 pt-4 space-y-3 text-sm">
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

                    {{-- Shipping line — updates reactively --}}
                    <div class="flex justify-between text-gray-500 font-medium" wire:key="shipping-line">
                        <span>
                            Shipping
                            @if ($selectedZoneId && $zones->firstWhere('id', $selectedZoneId))
                                <span class="text-[10px] text-gray-400 font-normal ml-1">
                                    ({{ $zones->firstWhere('id', $selectedZoneId)?->name }})
                                </span>
                            @endif
                        </span>
                        @if ($shippingCharge == 0)
                            <span class="text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded">Free</span>
                        @else
                            <span class="text-gray-900 font-bold">৳{{ number_format($shippingCharge, 2) }}</span>
                        @endif
                    </div>

                    <div class="flex justify-between items-center pt-4 mt-2 border-t border-gray-100">
                        <span class="text-base font-bold text-gray-900">Total to Pay</span>
                        <span class="text-xl font-extrabold text-primary-600 tracking-tight">৳{{ number_format($total, 2) }}</span>
                    </div>
                </div>

                <p class="text-center text-sm text-amber-600 font-semibold mb-3">
                    📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।
                </p>
                {{-- Place order button --}}
                <button wire:click="placeOrder"
                        wire:loading.attr="disabled"
                        class="mt-8 w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold py-4 rounded-full transition-all duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-0.5 flex items-center justify-center gap-2 text-base relative overflow-hidden group">
                    <span wire:loading.remove class="flex items-center gap-2">
                        Place Order Securely
                        <svg class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </span>
                    <span wire:loading class="flex items-center gap-2">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Processing...
                    </span>
                </button>

                <p class="text-center text-[11px] text-gray-400 mt-4 flex items-center justify-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Your personal data is encrypted and secure.
                </p>
            </div>
        </div>

    </div>
</div>

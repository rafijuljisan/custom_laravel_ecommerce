<div id="quick-checkout-root" class="ocean-page flex flex-col h-full">

    {{-- ══ Header ═══════════════════════════════════════════════════════ --}}
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
        @if ($showForm)
            <button type="button" wire:click="backToCart"
                    class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-gray-900 hover:text-primary-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Checkout
            </button>
        @else
            <h3 class="text-sm font-bold uppercase tracking-wide text-gray-900">Shopping Cart</h3>
        @endif

        <button type="button" @click="quickCheckoutOpen = false"
                class="flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-primary-600 transition">
            Close
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
            </svg>
        </button>
    </div>

    @if (count($cart) === 0)

        {{-- ══ Empty cart ═══════════════════════════════════════════════ --}}
        <div class="flex-1 flex flex-col items-center justify-center px-5 py-10 text-center">
            <p class="text-sm text-gray-400 font-medium">Your cart is empty.</p>
            <a href="{{ route('shop') }}" class="inline-block mt-3 text-sm font-bold text-primary-600 hover:text-primary-700">Continue Shopping →</a>
        </div>

    @else

        {{-- ══ Body ═════════════════════════════════════════════════════ --}}
        <div class="flex-1 overflow-y-auto sidebar-scroll px-5 py-4">

            @if (! $showForm)

                {{-- ── Step 1: cart lines ───────────────────────────────── --}}
                <div class="space-y-3">
                    @foreach ($cart as $item)
                        <div class="flex items-center gap-3 bg-white border border-gray-100 rounded-xl p-2.5 shadow-sm"
                             wire:key="quick-cart-{{ $item['key'] }}">

                            @if (! empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}"
                                     class="w-14 h-14 rounded-lg object-cover flex-shrink-0 border border-gray-200/60 bg-white">
                            @else
                                <div class="w-14 h-14 rounded-lg bg-gray-100 flex-shrink-0 border border-gray-200/60"></div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-800 truncate">{{ $item['name'] }}</p>
                                @if (! empty($item['variant']))
                                    <p class="text-[11px] text-gray-400 truncate">{{ $item['variant'] }}</p>
                                @endif

                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                                    {{-- Quantity stepper --}}
                                    <div class="flex items-center bg-white border border-gray-200 rounded-full px-1">
                                        <button type="button"
                                                wire:click="decrementQty('{{ $item['key'] }}')"
                                                wire:loading.attr="disabled"
                                                class="w-6 h-6 flex items-center justify-center text-gray-500 hover:text-primary-600 font-bold text-sm leading-none"
                                                aria-label="Decrease quantity">−</button>
                                        <span class="text-xs font-bold text-gray-800 w-6 text-center">{{ $item['quantity'] }}</span>
                                        <button type="button"
                                                wire:click="incrementQty('{{ $item['key'] }}')"
                                                wire:loading.attr="disabled"
                                                class="w-6 h-6 flex items-center justify-center text-gray-500 hover:text-primary-600 font-bold text-sm leading-none"
                                                aria-label="Increase quantity">+</button>
                                    </div>

                                    <span class="text-xs text-gray-500">× ৳{{ number_format($item['price'], 2) }}</span>
                                    <span class="text-xs font-extrabold text-gray-900">= ৳{{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                                </div>
                            </div>

                            <button type="button"
                                    wire:click="removeItem('{{ $item['key'] }}')"
                                    wire:loading.attr="disabled"
                                    class="text-gray-400 hover:text-red-500 transition shrink-0 p-1"
                                    aria-label="Remove {{ $item['name'] }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>

            @else

                {{-- ── Step 2: order summary + form ─────────────────────── --}}
                <div class="bg-white border border-gray-100 rounded-xl p-3 mb-5 space-y-1.5">
                    @foreach ($cart as $item)
                        <div class="flex items-start justify-between gap-3 text-xs" wire:key="quick-sum-{{ $item['key'] }}">
                            <span class="text-gray-700 font-medium min-w-0 truncate">
                                {{ $item['name'] }}@if (! empty($item['variant'])) <span class="text-gray-400">({{ $item['variant'] }})</span>@endif
                                <span class="text-gray-400">× {{ $item['quantity'] }}</span>
                            </span>
                            <span class="font-bold text-gray-900 shrink-0">৳{{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <form id="quick-order-form" wire:submit.prevent="placeQuickOrder" class="space-y-4">
                    {{-- Layer 6: Honeypot, invisible to real users, bots often auto-fill it --}}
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
                </form>

                {{-- Coupon — collapsed by default --}}
                <div x-data="{ showCoupon: {{ $discount > 0 ? 'true' : 'false' }} }" class="mt-4" wire:key="quick-coupon">
                    <button type="button" @click="showCoupon = !showCoupon"
                            class="flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition">
                        <span x-text="showCoupon ? 'Hide coupon code' : 'Have a coupon code?'"></span>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="showCoupon && 'rotate-180'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="showCoupon" x-transition.duration.150ms class="flex gap-2 mt-2.5" style="display: none;">
                        <input type="text" wire:model="coupon_code" wire:keydown.enter.prevent="applyCoupon"
                               placeholder="Coupon code"
                               class="flex-1 min-w-0 rounded-xl border border-gray-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary-500 uppercase font-medium">
                        <button type="button" wire:click="applyCoupon"
                                wire:loading.attr="disabled"
                                wire:target="applyCoupon"
                                class="bg-gray-900 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-gray-800 disabled:opacity-60 transition shrink-0">
                            Apply
                        </button>
                    </div>

                    @if ($couponError)
                        <p class="text-xs text-red-500 mt-2 font-medium" role="alert">{{ $couponError }}</p>
                    @endif
                    @if ($discount > 0)
                        <div class="flex items-center gap-1.5 mt-2 bg-green-50 text-green-700 px-3 py-1.5 rounded-lg text-xs font-bold">
                            ✓ Saved ৳{{ number_format($discount, 2) }}
                        </div>
                    @endif
                </div>

                @if ((bool) (int) \App\Models\Setting::get('full_checkout_enabled', '1'))
                    <p class="text-center text-[11px] text-gray-400 pt-4">
                        Prefer the full form? <a href="{{ route('checkout') }}" class="font-bold text-primary-600 hover:text-primary-700">Go to full checkout →</a>
                    </p>
                @endif

            @endif
        </div>

        {{-- ══ Footer ═══════════════════════════════════════════════════ --}}
        <div class="shrink-0 border-t border-gray-100">

            @if (! $showForm)

                {{-- ── You May Also Like ─────────────────────────────────── --}}
                @error('add_to_cart')
                    <p class="px-5 pt-3 text-xs font-semibold text-red-500" role="alert">{{ $message }}</p>
                @enderror

                @if ($recommended->isNotEmpty())
                    <div class="px-5 pt-4 pb-3 bg-gray-50/60" x-data>
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h4 class="text-base font-bold text-gray-900">আরও কিছু পছন্দের আইটেম</h4>
                                <div class="w-14 h-0.5 bg-primary-500 rounded-full mt-1"></div>
                            </div>

                            @if ($recommended->count() > 1)
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="$refs.rail.scrollBy({ left: -260, behavior: 'smooth' })"
                                            class="w-8 h-8 rounded-full bg-primary-600 hover:bg-primary-700 text-white flex items-center justify-center transition"
                                            aria-label="Previous">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                                        </svg>
                                    </button>
                                    <button type="button" @click="$refs.rail.scrollBy({ left: 260, behavior: 'smooth' })"
                                            class="w-8 h-8 rounded-full bg-primary-600 hover:bg-primary-700 text-white flex items-center justify-center transition"
                                            aria-label="Next">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div x-ref="rail"
                             class="flex gap-3 overflow-x-auto snap-x snap-mandatory -mx-5 px-5 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            @foreach ($recommended as $p)
                                @php
                                    $media = $p->getMedia('images');
                                    if ($media->isNotEmpty()) {
                                        $pm    = $media->first(fn ($m) => $m->getCustomProperty('is_primary', false)) ?? $media->first();
                                        $thumb = $pm->hasGeneratedConversion('thumb') ? $pm->getUrl('thumb') : $pm->getUrl();
                                    } else {
                                        $pi    = $p->images->firstWhere('is_primary', true) ?? $p->images->first();
                                        $thumb = $pi?->url;
                                    }

                                    $range      = $p->price_range;
                                    $hasVariant = $p->hasVariants();
                                    $fmt        = fn ($n) => '৳' . str_replace('.00', '', number_format((float) $n, 2));
                                @endphp

                                <div class="flex-none w-[88%] snap-start flex items-center gap-3 bg-white border border-gray-200 rounded-2xl p-3"
                                     wire:key="rec-{{ $p->id }}">
                                    <a href="{{ route('product.detail', $p->slug) }}"
                                       class="w-16 h-16 rounded-xl overflow-hidden bg-gray-50 flex-shrink-0 flex items-center justify-center">
                                        @if ($thumb)
                                            <img src="{{ $thumb }}" alt="{{ $p->name }}" loading="lazy" class="w-full h-full object-cover">
                                        @else
                                            <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        @endif
                                    </a>

                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('product.detail', $p->slug) }}"
                                           class="block text-sm font-semibold text-gray-800 hover:text-primary-600 transition line-clamp-2 leading-snug">
                                            {{ $p->name }}
                                        </a>

                                        <div class="mt-0.5 flex flex-wrap items-baseline gap-x-1.5">
                                            @if ($range)
                                                <span class="text-xs font-bold text-primary-600">{{ $fmt($range['min']) }} – {{ $fmt($range['max']) }}</span>
                                            @else
                                                <span class="text-xs font-bold text-primary-600">{{ $fmt($p->effective_price) }}</span>
                                                @if ($p->base_price > $p->effective_price)
                                                    <span class="text-[11px] text-gray-400 line-through">{{ $fmt($p->base_price) }}</span>
                                                @endif
                                            @endif
                                        </div>

                                        {{-- Variant products open the existing variant picker; simple products are added directly --}}
                                        <button type="button"
                                                wire:click="addToCart({{ $p->id }})"
                                                wire:loading.attr="disabled"
                                                class="mt-1.5 inline-flex items-center gap-1 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-[11px] font-bold px-3 py-1 rounded-full transition">
                                            @if ($hasVariant)
                                                Select
                                            @else
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 5v14M5 12h14"/>
                                                </svg>
                                                Add
                                            @endif
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ── Subtotal + Checkout ───────────────────────────────── --}}
                <div class="px-5 pt-3 pb-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-semibold text-gray-700">Subtotal:</span>
                        <span class="text-xl font-extrabold text-gray-900">৳{{ number_format($subtotal, 2) }}</span>
                    </div>
                    <x-shop.scroller placement="quick_checkout" size="md" class="mb-3" />
                    <button type="button" wire:click="openForm"
                            class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold uppercase tracking-wide py-3 rounded-lg transition shadow-md text-sm">
                        অর্ডার করুন
                    </button>
                </div>

            @else

                {{-- ── Totals + Confirm ──────────────────────────────────── --}}
                <div class="px-5 pt-4 pb-5">
                    <div class="space-y-1.5 text-sm mb-3">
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
                            @if ($shippingCharge == 0)
                                <span class="text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded">Free</span>
                            @else
                                <span class="text-gray-900 font-bold">৳{{ number_format($shippingCharge, 2) }}</span>
                            @endif
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                            <span class="font-bold text-gray-900">Total</span>
                            <span class="text-xl font-extrabold text-primary-600">৳{{ number_format($total, 2) }}</span>
                        </div>
                    </div>

                    <x-shop.scroller placement="quick_checkout" size="md" class="mb-3" />

                    @error('coupon_code')
                        <p class="text-xs text-red-500 font-semibold mb-2" role="alert">{{ $message }}</p>
                    @enderror

                    <button type="submit" form="quick-order-form"
                            wire:loading.attr="disabled"
                            wire:target="placeQuickOrder"
                            class="w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold py-3 rounded-lg transition shadow-md flex items-center justify-center gap-2 text-sm">
                        <span wire:loading.remove wire:target="placeQuickOrder">অর্ডার কনফার্ম করুন</span>
                        <span wire:loading wire:target="placeQuickOrder" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Processing...
                        </span>
                    </button>
                </div>

            @endif
        </div>

    @endif

    <x-shop.repeat-order-popup :popup="$repeatOrderPopup" />

    @if ($showCustomerConflictModal)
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

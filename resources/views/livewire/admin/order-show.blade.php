<div class="space-y-5">

    {{-- ============================================================
         Flash messages
    ============================================================ --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm"
             x-data x-init="setTimeout(() => $el.remove(), 6000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- ============================================================
         Header
    ============================================================ --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <div class="flex items-start gap-3 min-w-0">
            <a href="{{ route('admin.orders') }}"
               class="p-2 rounded-xl bg-white border border-gray-200 text-gray-500 hover:text-primary-600 hover:border-primary-200 hover:bg-primary-50 transition shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 truncate">
                        #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                    </h1>
                    <x-admin.status-pill :status="$order->status" />
                    <x-admin.status-pill :status="$order->payment_status" :map="['paid' => 'bg-green-100 text-green-800', 'unpaid' => 'bg-red-100 text-red-800', 'refunded' => 'bg-gray-200 text-gray-700']" />
                    @if ($order->is_flagged)
                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-50 text-red-600 border border-red-200">🚩 Flagged</span>
                    @endif
                    @if ($order->courier)
                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-indigo-100 text-indigo-700 uppercase">{{ $order->courier }}</span>
                    @endif
                </div>

                <p class="text-xs text-gray-500 mt-1">
                    {{ $order->created_at->format('d M Y · h:i A') }} · {{ $order->created_at->diffForHumans() }}
                </p>

                <p class="text-sm mt-1 flex flex-wrap items-center gap-x-2">
                    <span class="font-bold text-gray-800">{{ $order->customer_name }}</span>
                    @if ($order->customer_phone)
                        <a href="tel:{{ $order->customer_phone }}" class="font-mono font-bold text-primary-600 hover:underline">
                            📞 {{ $order->customer_phone }}
                        </a>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1">
                @if ($newerId)
                    <a href="{{ route('admin.orders.show', $newerId) }}"
                       class="px-3 py-2.5 rounded-xl bg-white border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition">‹ Newer</a>
                @endif
                @if ($olderId)
                    <a href="{{ route('admin.orders.show', $olderId) }}"
                       class="px-3 py-2.5 rounded-xl bg-white border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition">Older ›</a>
                @endif
            </div>

            <select wire:change="updateStatus($event.target.value)"
                class="text-xs font-bold rounded-xl px-3 py-2.5 border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>

            <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a1 1 0 001-1v-4a1 1 0 00-1-1H9a1 1 0 00-1 1v4a1 1 0 001 1zM7 9V4a1 1 0 011-1h8a1 1 0 011 1v5"/></svg>
                Invoice
            </a>
        </div>
    </div>

    {{-- ============================================================
         Body: main column + side column
    ============================================================ --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">

        {{-- ══════════════ MAIN COLUMN ══════════════ --}}
        <div class="xl:col-span-2 space-y-5">

            {{-- ── Items ─────────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900">
                        Items <span class="text-gray-400 font-bold">({{ $order->items->count() }})</span>
                    </h2>
                    <span class="text-xs font-bold text-gray-400 uppercase">{{ $order->payment_method ?: '—' }}</span>
                </div>

                <div class="divide-y divide-gray-100">
                    @foreach ($order->items as $item)
                        @php $thumb = $item->product?->primary_image_url; @endphp
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            <div class="w-12 h-12 rounded-xl bg-gray-50 border border-gray-100 overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($thumb)
                                    <img src="{{ $thumb }}" alt="" class="w-full h-full object-cover">
                                @else
                                    <span class="text-lg text-gray-300">📦</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-gray-800 truncate">{{ $item->product_name }}</p>
                                @if ($item->variant_name)
                                    <p class="text-[11px] font-bold text-primary-600 uppercase tracking-wide">{{ $item->variant_name }}</p>
                                @endif
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Qty {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}
                                    @if ($item->product?->weight_grams)
                                        · {{ number_format($item->product->weight_grams) }} g
                                    @endif
                                </p>
                            </div>
                            <span class="text-sm font-black text-gray-900 shrink-0">৳{{ number_format($item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                @php $discount = max(0, (float) $order->subtotal + (float) $order->shipping_cost - (float) $order->total); @endphp
                <div class="bg-gray-50 border-t border-gray-100 px-5 py-4 space-y-1.5">
                    <div class="flex justify-between text-sm text-gray-500 font-medium">
                        <span>Subtotal</span><span class="text-gray-800">৳{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-500 font-medium">
                        <span>Shipping @if ($order->shippingZone) <span class="text-gray-400">({{ $order->shippingZone->name }})</span> @endif</span>
                        <span class="text-gray-800">৳{{ number_format($order->shipping_cost, 2) }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-sm text-green-600 font-medium">
                            <span>Discount</span><span>−৳{{ number_format($discount, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-end border-t border-gray-200 pt-2.5 mt-1">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Total</span>
                        <span class="text-xl font-black text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- ── Shipping & Courier ────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <h2 class="text-sm font-black text-gray-900">Shipping &amp; Courier</h2>

                {{-- Delivery summary: exactly what the courier will receive --}}
                @php
                    $courierAddress = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
                @endphp
                <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Delivery To</h4>
                        <button type="button" wire:click="startEditingCustomer"
                            x-on:click="document.getElementById('customer-card').scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="text-[11px] font-bold text-primary-600 hover:text-primary-700 transition">
                            Edit
                        </button>
                    </div>
                    <p class="text-sm font-bold text-gray-900">{{ $order->customer_name }}</p>
                    <p class="text-sm font-mono text-gray-700 mt-0.5">{{ $order->customer_phone ?: '—' }}</p>
                    <p class="text-sm text-gray-600 mt-1.5 leading-snug break-words">{{ $courierAddress ?: 'No address on this order.' }}</p>

                    <div class="flex items-center justify-between border-t border-gray-200 mt-3 pt-2.5">
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                            {{ $order->payment_method === 'cod' ? 'Collect (COD)' : 'Prepaid' }}
                        </span>
                        <span class="text-sm font-black {{ $order->payment_method === 'cod' ? 'text-gray-900' : 'text-gray-400' }}">
                            ৳{{ number_format($order->payment_method === 'cod' ? $order->total : 0, 2) }}
                        </span>
                    </div>
                </div>

                @if ($order->courier)
                    {{-- Already booked --}}
                    <div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3.5">
                        <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Booked via {{ ucfirst($order->courier) }}</p>
                        <p class="text-sm font-mono font-bold text-indigo-900">{{ $order->consignment_id }}</p>
                        @if ($order->courier_status)
                            <p class="text-xs text-gray-500 mt-1">Status: <span class="font-bold">{{ $order->courier_status }}</span></p>
                        @endif
                    </div>

                    <button wire:click="syncCourierStatus"
                        class="w-full py-2.5 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition">
                        <span wire:loading.remove wire:target="syncCourierStatus">↻ Sync Status</span>
                        <span wire:loading wire:target="syncCourierStatus">Syncing…</span>
                    </button>
                @else
                    {{-- Choose a courier --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach ([
                            ['steadfast', 'steadfast.png', 'Steadfast'],
                            ['redx',      'redx.png',      'RedX'],
                            ['pathao',    'pathao.png',    'Pathao'],
                            ['carrybee',  'carrybee.png',  'Carrybee'],
                        ] as [$val, $logo, $label])
                            <label class="cursor-pointer" title="{{ $label }}">
                                <input type="radio" wire:model.live="selectedCourier" value="{{ $val }}" class="sr-only">
                                <div class="flex items-center justify-center border-2 rounded-xl py-4 px-2 transition
                                    {{ $selectedCourier === $val ? 'border-indigo-500 bg-indigo-50' : 'border-gray-100 hover:border-indigo-200' }}">
                                    <img src="{{ asset($logo) }}" alt="{{ $label }}" class="h-9 max-w-full object-contain">
                                </div>
                            </label>
                        @endforeach
                    </div>

                    @if ($selectedCourier === 'pathao')
                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                            ⚠️ Pathao requires pre-configured store/city/zone IDs in <code>.env</code>.
                        </p>
                    @endif

                    {{-- Steadfast --}}
                    @if ($selectedCourier === 'steadfast')
                        <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                            @if ($steadfastUsingFallback)
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Couldn't reach Steadfast's live district/thana list — showing local reference
                                    data instead, which may not exactly match Steadfast's coverage. Check your
                                    Steadfast API credentials in Settings if this persists.
                                </p>
                            @else
                                <p class="text-[11px] text-gray-400">
                                    District/thana list is pulled live from Steadfast so it matches their actual coverage.
                                </p>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">District</label>
                                    <input type="text" list="sf-districts-list-show" wire:model.live.debounce.300ms="steadfastDistrictName"
                                        placeholder="Type to search…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <datalist id="sf-districts-list-show">
                                        @foreach ($this->steadfastDistricts as $districtName)
                                            <option value="{{ $districtName }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Thana</label>
                                    <input type="text" list="sf-thanas-list-show" wire:model.live.debounce.300ms="steadfastThanaName"
                                        @disabled(! $steadfastDistrictName) placeholder="Type to search…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                    <datalist id="sf-thanas-list-show">
                                        @foreach ($this->steadfastThanas as $thanaName)
                                            <option value="{{ $thanaName }}">
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Carrybee --}}
                    @if ($selectedCourier === 'carrybee')
                        @php $cbStores = $this->carrybeeStoreOptions; @endphp

                        <div class="space-y-1.5 bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                            <label class="block text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Pickup Store</label>

                            @if (empty($cbStores))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ No Carrybee store configured.
                                    <a href="{{ route('admin.settings') }}" class="underline font-bold">Add one in Settings → Courier</a>.
                                </p>
                            @else
                                <select wire:model="carrybeeStoreId"
                                    class="w-full text-xs font-semibold rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                    @foreach ($cbStores as $store)
                                        <option value="{{ $store['store_id'] }}">{{ $store['name'] }}{{ $store['is_default'] ? ' (default)' : '' }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">City</label>
                                    <input type="text" list="cb-cities-list-show" wire:model.live.debounce.300ms="carrybeeCityName"
                                        placeholder="Type to search…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <datalist id="cb-cities-list-show">
                                        @foreach ($carrybeeCities as $city)
                                            <option value="{{ $city['name'] }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Zone</label>
                                    <input type="text" list="cb-zones-list-show" wire:model.live.debounce.300ms="carrybeeZoneName"
                                        @disabled(empty($carrybeeZones)) placeholder="Type to search…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                    <datalist id="cb-zones-list-show">
                                        @foreach ($carrybeeZones as $zone)
                                            <option value="{{ $zone['name'] }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Area</label>
                                    <input type="text" list="cb-areas-list-show" wire:model.live.debounce.300ms="carrybeeAreaName"
                                        @disabled(empty($carrybeeAreas)) placeholder="Optional — type to search…" autocomplete="off"
                                        class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                    <datalist id="cb-areas-list-show">
                                        @foreach ($carrybeeAreas as $area)
                                            <option value="{{ $area['name'] }}">
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>

                            @if (empty($carrybeeCities))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Couldn't load cities. Check your Carrybee credentials in Settings → Courier.
                                </p>
                            @endif

                            <div>
                                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1.5">Delivery Type</label>
                                <div class="flex gap-2">
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" wire:model="carrybeeDeliveryType" value="1" class="sr-only">
                                        <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                            {{ $carrybeeDeliveryType == 1 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                            Normal
                                        </div>
                                    </label>
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" wire:model="carrybeeDeliveryType" value="2" class="sr-only">
                                        <div class="text-center text-xs font-bold rounded-lg py-2 border-2 transition
                                            {{ $carrybeeDeliveryType == 2 ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-500' }}">
                                            Express
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Parcel Weight (grams)</label>
                            <div class="flex items-center gap-2">
                                <input type="number" min="1" max="25000" step="1"
                                    wire:model.live.debounce.400ms="courierWeightGrams"
                                    class="flex-1 min-w-0 text-sm font-semibold rounded-lg border border-gray-200 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                <span class="text-xs font-bold text-gray-500 shrink-0">
                                    = {{ number_format(((int) $courierWeightGrams) / 1000, 3) }} kg
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1.5">Auto-calculated from product weight × quantity. Adjust it if the parcel differs.</p>
                            @if ($order->items->contains(fn ($i) => empty($i->product?->weight_grams)))
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2">
                                    ⚠️ Some items have no weight set on the product, so this may be a default. Please check it.
                                </p>
                            @endif
                            @error('courierWeightGrams') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <button wire:click="bookShipment"
                        wire:loading.attr="disabled" wire:target="bookShipment"
                        class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-50">
                        <span wire:loading.remove wire:target="bookShipment">Book with {{ ucfirst($selectedCourier) }}</span>
                        <span wire:loading wire:target="bookShipment">Booking…</span>
                    </button>
                @endif
            </div>

            {{-- ── Tracking ──────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-black text-gray-900">Shipment Tracking</h2>

                @if ($order->tracking_number)
                    <div class="flex items-center gap-3 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-blue-800 uppercase tracking-wide">Active Tracking</p>
                            <p class="text-sm font-mono font-bold text-blue-900 mt-0.5 truncate">{{ $order->tracking_number }}</p>
                        </div>
                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" target="_blank" class="shrink-0 text-xs font-bold text-blue-600 underline">Track →</a>
                        @endif
                    </div>
                @endif

                <input type="text" wire:model="edit_tracking_number" placeholder="Tracking number"
                    class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('edit_tracking_number') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                <input type="url" wire:model="edit_tracking_url" placeholder="Tracking URL (optional)"
                    class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('edit_tracking_url') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                <button wire:click="updateTracking"
                    class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                    Save Tracking
                </button>
                <p class="text-xs text-gray-400">Saving a tracking number marks this order <strong>Shipped</strong> automatically.</p>
            </div>
        </div>

        {{-- ══════════════ SIDE COLUMN ══════════════ --}}
        <div class="space-y-5">

            {{-- ── Customer ──────────────────────────────────────── --}}
            <div id="customer-card" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-black text-gray-900">Customer</h2>
                    @if (! $editingCustomer)
                        <button type="button" wire:click="startEditingCustomer" class="text-xs font-bold text-primary-600 hover:text-primary-700">Edit</button>
                    @endif
                </div>

                @if ($editingCustomer)
                    <form wire:submit="updateOrderDetails" class="space-y-3">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                            <input type="text" wire:model="edit_name" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                            <input type="text" wire:model="edit_phone" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email (optional)</label>
                            <input type="email" wire:model="edit_email" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('edit_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                            <textarea wire:model="edit_address" rows="3" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                            @error('edit_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                                <input type="text" wire:model="edit_city" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                @error('edit_city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Thana / Postal</label>
                                <input type="text" wire:model="edit_postal" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                @error('edit_postal') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" wire:click="cancelEditingCustomer"
                                class="px-4 py-2.5 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="updateOrderDetails"
                                class="flex-1 py-2.5 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 transition shadow-sm disabled:opacity-60">
                                <span wire:loading.remove wire:target="updateOrderDetails">Save Details</span>
                                <span wire:loading wire:target="updateOrderDetails">Saving…</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="space-y-2 text-sm">
                        <p class="font-bold text-gray-900">{{ $order->customer_name }}</p>
                        @if ($order->customer_phone)
                            <a href="tel:{{ $order->customer_phone }}" class="inline-flex items-center gap-1.5 font-mono font-bold text-primary-600 hover:underline">
                                📞 {{ $order->customer_phone }}
                            </a>
                        @endif
                        @if ($order->customer_email)
                            <p class="text-gray-500 break-all">{{ $order->customer_email }}</p>
                        @endif
                        <p class="text-gray-600 leading-snug break-words">
                            {{ collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ') ?: 'No address.' }}
                        </p>
                    </div>

                    @if ($history && $history['total'] > 0)
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-gray-100 text-gray-600">{{ $history['total'] }} previous order(s)</span>
                            @if ($history['delivered'] > 0)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-green-100 text-green-700">{{ $history['delivered'] }} delivered</span>
                            @endif
                            @if ($history['cancelled'] > 0)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-100 text-red-700">{{ $history['cancelled'] }} cancelled</span>
                            @endif
                        </div>
                    @elseif ($history)
                        <p class="text-[11px] text-gray-400 mt-3">First order from this phone number.</p>
                    @endif

                    @if ($order->user_id)
                        <a href="{{ route('admin.customers.show', $order->user_id) }}" class="inline-block mt-3 text-xs font-bold text-primary-600 hover:underline">
                            View customer profile →
                        </a>
                    @endif
                @endif

                @if ($order->notes)
                    <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-sm text-amber-900">
                        <span class="font-bold block mb-1 text-xs uppercase tracking-wide">Customer Note</span>
                        {{ $order->notes }}
                    </div>
                @endif
            </div>

            {{-- ── Payment ───────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-black text-gray-900">Payment</h2>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500 font-medium">Method</span>
                    <span class="font-bold text-gray-800 uppercase">{{ $order->payment_method ?: '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-gray-500 font-medium">Status</span>
                    <select wire:change="updatePaymentStatus($event.target.value)"
                        class="text-xs font-bold rounded-lg px-2 py-1.5 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                        @foreach (['unpaid', 'paid', 'refunded'] as $ps)
                            <option value="{{ $ps }}" @selected($order->payment_status === $ps)>{{ ucfirst($ps) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- ── Fraud & Risk ──────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-gray-900">Fraud &amp; Risk</h2>
                    <button wire:click="runFraudCheck" class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                        <span wire:loading.remove wire:target="runFraudCheck">{{ $order->fraud_status ? 'Re-check' : 'Run Check' }}</span>
                        <span wire:loading wire:target="runFraudCheck">Checking…</span>
                    </button>
                </div>

                @if ($order->is_flagged)
                    <div class="bg-red-50 border border-red-200 rounded-xl p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">🚩 Flagged for Review</h4>
                            <button wire:click="unflagOrder" class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1 rounded-lg transition">Clear</button>
                        </div>
                        @if (is_array($order->flag_reasons) && count($order->flag_reasons) > 0)
                            <ul class="space-y-1">
                                @foreach ($order->flag_reasons as $reason)
                                    <li class="text-xs text-red-700">• {{ $reason }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                @if ($order->fraud_status)
                    @php
                        $fs = $order->fraud_status;
                        $badgeClass = match ($fs) {
                            'fraud'      => 'bg-red-100 text-red-700 border-red-200',
                            'suspicious' => 'bg-amber-100 text-amber-700 border-amber-200',
                            'safe'       => 'bg-green-100 text-green-700 border-green-200',
                            default      => 'bg-gray-100 text-gray-500 border-gray-200',
                        };
                        $icon = match ($fs) { 'fraud' => '🚨', 'suspicious' => '⚠️', 'safe' => '✅', default => '❓' };
                    @endphp
                    <div class="flex items-center justify-between rounded-xl px-4 py-3 border {{ $badgeClass }}">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">{{ $icon }}</span>
                            <div>
                                <p class="text-sm font-black capitalize">{{ ucfirst($fs) }}</p>
                                @if ($order->fraud_checked_at)
                                    <p class="text-[11px] opacity-70">{{ $order->fraud_checked_at->diffForHumans() }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($order->fraud_score !== null)
                            <div class="text-right">
                                <p class="text-xs font-bold opacity-60 uppercase">Cancel Rate</p>
                                <p class="text-lg font-black">{{ number_format($order->fraud_score, 1) }}%</p>
                            </div>
                        @endif
                    </div>

                    @php $rawData = $order->fraud_data ?? []; @endphp
                    <div class="space-y-2">
                        @foreach (['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'] as $courierKey)
                            @if (isset($rawData[$courierKey]) && ! isset($rawData[$courierKey]['error']))
                                @php $cd = $rawData[$courierKey]; @endphp
                                <div class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 border border-gray-100">
                                    <span class="text-xs font-bold text-gray-600 capitalize">{{ $courierKey }}</span>
                                    <div class="flex items-center gap-3 text-xs font-medium">
                                        <span class="text-green-600">✓ {{ $cd['success'] ?? 0 }}</span>
                                        <span class="text-red-500">✗ {{ $cd['cancel'] ?? 0 }}</span>
                                        <span class="font-bold text-gray-700 w-10 text-right">{{ number_format($cd['success_ratio'] ?? 0, 0) }}%</span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-400">Not checked yet.</p>
                @endif

                <div class="flex items-center gap-2">
                    @if ($order->fraud_status !== 'fraud')
                        <button wire:click="markAsFraud"
                            wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                            class="flex-1 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">
                            🚫 Mark Fraud
                        </button>
                    @endif
                    @if ($order->fraud_status !== 'safe')
                        <button wire:click="markAsSafe"
                            class="flex-1 text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-2 rounded-lg transition">
                            ✅ Mark Safe
                        </button>
                    @endif
                </div>
            </div>

            {{-- ── Meta Purchase ─────────────────────────────────── --}}
            <div class="rounded-2xl border p-5 {{ $order->fb_purchase_sent_at ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200' }}">
                <h2 class="text-xs font-bold uppercase tracking-wider {{ $order->fb_purchase_sent_at ? 'text-green-700' : 'text-amber-700' }}">
                    Meta Purchase Event
                </h2>

                @if ($order->fb_purchase_sent_at)
                    <p class="text-xs text-green-700 mt-1">
                        ✅ Sent {{ $order->fb_purchase_sent_at->diffForHumans() }}
                        @if ($order->purchaseConfirmedBy) by {{ $order->purchaseConfirmedBy->name }} @endif
                    </p>
                    <button wire:click="resendPurchase"
                        wire:confirm="Re-send the Purchase event for this order to Meta?"
                        wire:loading.attr="disabled" wire:target="resendPurchase"
                        class="mt-3 w-full py-2.5 bg-white border border-green-300 text-green-700 hover:bg-green-100 disabled:opacity-60 text-xs font-bold rounded-xl transition">
                        <span wire:loading.remove wire:target="resendPurchase">↻ Resend Purchase Event</span>
                        <span wire:loading wire:target="resendPurchase">Sending…</span>
                    </button>
                @else
                    <p class="text-xs text-amber-700 mt-1">⚠️ Not sent yet. Confirm this is a genuine order first.</p>
                    <button wire:click="confirmPurchase"
                        wire:confirm="Confirm this is a genuine order and send the Purchase event to Meta?"
                        wire:loading.attr="disabled" wire:target="confirmPurchase"
                        class="mt-3 w-full py-2.5 bg-green-600 hover:bg-green-700 disabled:opacity-60 text-white text-xs font-bold rounded-xl transition shadow-sm">
                        <span wire:loading.remove wire:target="confirmPurchase">✓ Confirm Purchase</span>
                        <span wire:loading wire:target="confirmPurchase">Sending…</span>
                    </button>
                @endif
            </div>

            {{-- ── Status history ────────────────────────────────── --}}
            @if ($order->statusHistory->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                    <h2 class="text-sm font-black text-gray-900 mb-3">Status History</h2>
                    <div class="space-y-3">
                        @foreach ($order->statusHistory->sortByDesc('created_at') as $entry)
                            <div class="flex items-start gap-3 text-sm">
                                <div class="w-1.5 h-1.5 rounded-full bg-primary-400 mt-1.5 shrink-0"></div>
                                <div class="min-w-0">
                                    <span class="font-bold text-gray-800 capitalize">{{ $entry->status }}</span>
                                    @if ($entry->note)
                                        <span class="text-gray-400 text-xs ml-1">— {{ $entry->note }}</span>
                                    @endif
                                    <p class="text-xs text-gray-400">{{ $entry->created_at->format('d M Y, h:i A') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

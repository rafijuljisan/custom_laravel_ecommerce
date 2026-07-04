<div class="min-h-screen bg-gray-50 py-12 px-4">
    <div class="max-w-2xl mx-auto space-y-8">

        {{-- Header --}}
        <div class="text-center">
            <h1 class="text-3xl font-black text-gray-900 tracking-tight">Track Your Order</h1>
            <p class="text-gray-500 mt-2 text-sm font-medium">Enter your order number to see the latest status.</p>
        </div>

       {{-- Search Form --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">

            {{-- Tabs --}}
            <div class="flex gap-2 mb-6 bg-gray-100 p-1 rounded-xl">
                <button type="button"
                        wire:click="$set('searchType', 'order_number')"
                        class="flex-1 py-2.5 text-xs font-bold rounded-lg transition uppercase tracking-wider
                            {{ $searchType === 'order_number' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500' }}">
                    Order Number
                </button>
                <button type="button"
                        wire:click="$set('searchType', 'phone')"
                        class="flex-1 py-2.5 text-xs font-bold rounded-lg transition uppercase tracking-wider
                            {{ $searchType === 'phone' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500' }}">
                    Phone Number
                </button>
            </div>

            <form wire:submit="track" class="space-y-5">
                @if ($searchType === 'order_number')
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Order Number</label>
                        <input type="text" wire:model="orderNumber" placeholder="e.g. ORD-ABC123"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition font-medium">
                        @error('orderNumber') <p class="text-xs text-red-500 mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Phone Number</label>
                        <input type="tel" wire:model="phone" placeholder="e.g. 01712345678"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition font-medium">
                        @error('phone') <p class="text-xs text-red-500 mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($errorMessage)
                    <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-100 text-red-700 rounded-xl text-sm shadow-sm">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-bold">{{ $errorMessage }}</span>
                    </div>
                @endif

                <button type="submit"
                        class="w-full py-3.5 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    Track Order
                </button>
            </form>
        </div>

        {{-- Multiple orders found (phone search) --}}
        @if ($orders)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h3 class="text-sm font-bold text-gray-900 mb-4">{{ $orders->count() }} orders found for this number</h3>
                <div class="space-y-3">
                    @foreach ($orders as $o)
                        @php
                            $firstItem   = $o->items->first();
                            $extraCount  = $o->items->count() - 1;
                            $thumbUrl    = $firstItem?->product?->primary_image_url;

                            $statusStyles = [
                                'pending'    => 'bg-amber-50 text-amber-700 border-amber-100',
                                'processing' => 'bg-blue-50 text-blue-700 border-blue-100',
                                'shipped'    => 'bg-indigo-50 text-indigo-700 border-indigo-100',
                                'delivered'  => 'bg-green-50 text-green-700 border-green-100',
                                'cancelled'  => 'bg-red-50 text-red-700 border-red-100',
                            ];
                            $statusClass = $statusStyles[$o->status] ?? 'bg-gray-50 text-gray-600 border-gray-100';
                        @endphp
                        <button type="button" wire:click="selectOrder({{ $o->id }})"
                                class="w-full flex items-center gap-4 bg-gray-50 hover:bg-gray-100 border border-gray-100 rounded-xl px-4 py-4 text-left transition">

                            {{-- Thumbnail --}}
                            <div class="w-14 h-14 rounded-lg bg-white border border-gray-200 flex-shrink-0 overflow-hidden flex items-center justify-center">
                                @if ($thumbUrl)
                                    <img src="{{ $thumbUrl }}" alt="{{ $firstItem->product_name }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16M4 6a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2M4 6l4-4h8l4 4"/>
                                    </svg>
                                @endif
                            </div>

                            {{-- Product + order meta --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">
                                    {{ $firstItem?->product_name ?? 'Order' }}
                                    @if ($extraCount > 0)
                                        <span class="text-gray-400 font-medium">+{{ $extraCount }} more</span>
                                    @endif
                                </p>
                                <p class="text-xs text-primary-600 font-bold mt-0.5">#{{ $o->order_number }}</p>
                                <p class="text-xs text-gray-400 font-medium mt-0.5">{{ $o->created_at->format('d M Y, h:i A') }}</p>
                            </div>

                            {{-- Price + status --}}
                            <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                <span class="text-sm font-black text-gray-900">৳{{ number_format($o->total, 2) }}</span>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-md border {{ $statusClass }}">
                                    {{ ucfirst($o->status) }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Order Result --}}
        @if ($order)
            @php
                $steps        = ['pending', 'processing', 'shipped', 'delivered'];
                $stepLabels   = ['Order Placed', 'Processing', 'Shipped', 'Delivered'];
                $stepIcons    = [
                    'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                    'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                    'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
                    'M5 13l4 4L19 7',
                ];
                $currentIndex = array_search($order->status, $steps);
                $isCancelled  = $order->status === 'cancelled';
            @endphp

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 space-y-8">

                {{-- Order Meta --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-gray-900 tracking-tight">Order #{{ $order->order_number }}</h2>
                        <p class="text-xs text-gray-500 mt-1 font-medium">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    @if ($isCancelled)
                        <span class="px-3 py-1.5 text-[10px] font-bold bg-red-50 border border-red-100 text-red-700 rounded-lg uppercase tracking-wider w-fit">
                            Cancelled
                        </span>
                    @endif
                </div>

                {{-- Stepper --}}
                @if (!$isCancelled)
                    <div class="relative flex items-center justify-between pt-2">
                        <div class="absolute top-5 left-0 right-0 h-0.5 bg-gray-100 z-0"></div>
                        @if ($currentIndex > 0)
                            <div class="absolute top-5 left-0 h-0.5 bg-primary-500 z-0 transition-all duration-500"
                                 style="width: {{ ($currentIndex / (count($steps) - 1)) * 100 }}%"></div>
                        @endif

                        @foreach ($steps as $i => $step)
                            @php $done = $i <= $currentIndex; @endphp
                            <div class="relative z-10 flex flex-col items-center gap-3 flex-1">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center border-2 transition-all duration-300
                                            {{ $done ? 'bg-primary-600 border-primary-600 shadow-lg shadow-primary-100' : 'bg-white border-gray-200' }}">
                                    <svg class="w-5 h-5 {{ $done ? 'text-white' : 'text-gray-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $stepIcons[$i] }}"/>
                                    </svg>
                                </div>
                                <span class="text-[10px] font-bold text-center {{ $done ? 'text-gray-900' : 'text-gray-400' }} uppercase tracking-wider leading-tight">
                                    {{ $stepLabels[$i] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ── NEW: Shipment Tracking Card ──────────────────── --}}
                @if ($order->tracking_number)
                    <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-blue-500 uppercase tracking-wider">Tracking Number</p>
                                <p class="text-base font-mono font-extrabold text-blue-900 mt-0.5 tracking-wider">
                                    {{ $order->tracking_number }}
                                </p>
                                @if ($order->shippingZone)
                                    <p class="text-xs text-blue-600 font-medium mt-0.5">
                                        Zone: {{ $order->shippingZone->name }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700
                                      text-white text-sm font-bold rounded-xl transition shadow-sm flex-shrink-0">
                                Track Parcel
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Info Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Shipping To</p>
                        <p class="font-bold text-gray-900">{{ $order->customer_name }}</p>
                        <p class="text-gray-500 text-xs mt-1 font-medium leading-relaxed">
                            {{ $order->shipping_address }}, {{ $order->city }}
                        </p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Payment</p>
                        <p class="font-bold text-gray-900 capitalize">{{ $order->payment_method ?? 'N/A' }}</p>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md mt-2 inline-block
                            {{ $order->payment_status === 'paid'
                                ? 'bg-primary-50 text-primary-700 border border-primary-100'
                                : 'bg-red-50 text-red-700 border border-red-100' }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </div>

                    {{-- Shipping zone + charge --}}
                    @if ($order->shippingZone)
                        <div class="bg-gray-50 rounded-xl p-5 border border-gray-100 sm:col-span-2">
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Delivery</p>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-bold text-gray-900">{{ $order->shippingZone->name }}</p>
                                    @if ($order->weight_kg)
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Weight: {{ number_format($order->weight_kg, 2) }} kg
                                        </p>
                                    @endif
                                </div>
                                @if ($order->shipping_cost == 0)
                                    <span class="text-xs font-bold text-green-600 bg-green-50 px-3 py-1 rounded-lg border border-green-100">
                                        Free Shipping
                                    </span>
                                @else
                                    <span class="text-sm font-extrabold text-gray-900">
                                        ৳{{ number_format($order->shipping_cost, 2) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Items --}}
                <div class="border-t border-gray-100 pt-8">
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Items Ordered</h3>
                    <div class="space-y-3">
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between bg-white border border-gray-100 rounded-xl px-5 py-4 shadow-sm">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                    @if ($item->variant_name)
                                        <p class="text-[10px] text-primary-600 font-bold uppercase tracking-wider mt-0.5">
                                            {{ $item->variant_name }}
                                        </p>
                                    @endif
                                    <p class="text-xs text-gray-500 font-medium mt-1">
                                        Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}
                                    </p>
                                </div>
                                <span class="font-black text-sm text-gray-900">৳{{ number_format($item->subtotal, 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 bg-primary-800 text-white rounded-2xl p-5 flex items-center justify-between shadow-md">
                        <span class="text-xs font-bold uppercase tracking-wider text-primary-100">Total Paid</span>
                        <span class="text-2xl font-black text-white tracking-tight">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>

                {{-- Status History --}}
                @if ($order->statusHistory->isNotEmpty())
                    <div class="border-t border-gray-100 pt-8">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-5">Status History</h3>
                        <div class="space-y-4">
                            @foreach ($order->statusHistory->sortByDesc('created_at') as $history)
                                <div class="flex items-start gap-4 text-sm">
                                    <div class="w-2.5 h-2.5 rounded-full bg-primary-500 mt-1.5 flex-shrink-0 shadow-sm"></div>
                                    <div>
                                        <span class="font-bold text-gray-900 capitalize">{{ $history->status }}</span>
                                        @if ($history->note)
                                            <span class="text-gray-500 text-xs font-medium ml-1">– {{ $history->note }}</span>
                                        @endif
                                        <p class="text-xs text-gray-400 font-medium mt-0.5">
                                            {{ $history->created_at->format('d M Y, h:i A') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>
        @endif

    </div>
</div>

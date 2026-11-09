@php
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
@endphp
<div class="{{ in_array($theme, ['ocean', 'caravan', 'glass'], true) ? '' : 'bg-gray-50' }} {{ in_array($theme, ['caravan', 'glass'], true) ? 'cv-page' : '' }} py-10 px-4">
    <div class="max-w-2xl mx-auto space-y-6">

        {{-- Header --}}
        <div>
            <h1 class="text-xl font-bold {{ $theme === 'ocean' ? 'text-luminous text-white' : 'text-gray-900' }}">Track Your Order</h1>
            <p class="{{ $theme === 'ocean' ? 'text-white/60' : 'text-gray-500' }} mt-1 text-sm">Enter your order number or phone number to see the latest status.</p>
        </div>

        {{-- Search Form --}}
        <div class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl p-5 sm:p-6">

            <form wire:submit="track" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1.5">Order Number or Phone Number</label>
                    <div class="relative">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" wire:model="query" placeholder="e.g. LSXXXXXXXXXX or 01712345678"
                            class="w-full pl-10 pr-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                    </div>
                    @error('query') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                @if ($errorMessage)
                    <div class="flex items-center gap-2 px-3.5 py-2.5 bg-red-50 border border-red-100 text-red-700 rounded-xl text-sm">
                        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-medium">{{ $errorMessage }}</span>
                    </div>
                @endif

                <button type="submit"
                        class="w-full py-3 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    Track Order
                </button>
            </form>
        </div>

        {{-- Multiple orders found (phone search) --}}
        @if ($orders)
            <div class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl p-5 sm:p-6">
                <h3 class="text-sm font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }} mb-3">{{ $orders->count() }} order{{ $orders->count() !== 1 ? 's' : '' }} found</h3>
                <div class="{{ $theme === 'ocean' ? 'divide-y divide-white/10' : 'divide-y divide-gray-100' }}">
                    @foreach ($orders as $o)
                        @php
                            $firstItem   = $o->items->first();
                            $extraCount  = $o->items->count() - 1;
                            $thumbUrl    = $firstItem?->product?->primary_image_url;

                            $statusStyles = [
                                'pending'    => 'bg-amber-50 text-amber-700',
                                'processing' => 'bg-blue-50 text-blue-700',
                                'shipped'    => 'bg-indigo-50 text-indigo-700',
                                'delivered'  => 'bg-green-50 text-green-700',
                                'cancelled'  => 'bg-red-50 text-red-700',
                            ];
                            $statusClass = $statusStyles[$o->status] ?? 'bg-gray-50 text-gray-600';
                        @endphp
                        <button type="button" wire:click="selectOrder({{ $o->id }})"
                                class="w-full flex items-center gap-3 py-3.5 text-left hover:bg-gray-50 -mx-2 px-2 rounded-lg transition">

                            <div class="w-12 h-12 rounded-lg bg-gray-50 border border-gray-100 flex-shrink-0 overflow-hidden flex items-center justify-center">
                                @if ($thumbUrl)
                                    <img src="{{ $thumbUrl }}" alt="{{ $firstItem->product_name }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M4 6h16M4 6a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2M4 6l4-4h8l4 4"/>
                                    </svg>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">
                                    {{ $firstItem?->product_name ?? 'Order' }}
                                    @if ($extraCount > 0)
                                        <span class="text-gray-400 font-normal">+{{ $extraCount }} more</span>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-400 mt-0.5">#{{ $o->order_number }} · {{ $o->created_at->format('d M Y') }}</p>
                            </div>

                            <div class="flex flex-col items-end gap-1 flex-shrink-0">
                                <span class="text-sm font-bold text-gray-900">৳{{ number_format($o->total, 2) }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $statusClass }}">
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
                $stepLabels   = ['Placed', 'Processing', 'Shipped', 'Delivered'];
                $currentIndex = array_search($order->status, $steps);
                $isCancelled  = $order->status === 'cancelled';
            @endphp

            <div class="{{ $theme === 'ocean' ? 'glass-water' : 'bg-white border border-gray-100' }} rounded-2xl p-5 sm:p-6 space-y-6">

                {{-- Order Meta --}}
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">Order #{{ $order->order_number }}</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    @if ($isCancelled)
                        <span class="px-2.5 py-1 text-xs font-bold bg-red-50 text-red-700 rounded-full shrink-0">Cancelled</span>
                    @endif
                </div>

                {{-- Stepper --}}
                @if (!$isCancelled)
                    <div class="relative flex items-center justify-between pt-1">
                        <div class="absolute top-3 left-0 right-0 h-0.5 bg-gray-100"></div>
                        @if ($currentIndex > 0)
                            <div class="absolute top-3 left-0 h-0.5 bg-primary-500 transition-all duration-500"
                                 style="width: {{ ($currentIndex / (count($steps) - 1)) * 100 }}%"></div>
                        @endif

                        @foreach ($steps as $i => $step)
                            @php $done = $i <= $currentIndex; @endphp
                            <div class="relative flex flex-col items-center gap-2 flex-1">
                                <div class="w-6 h-6 rounded-full flex items-center justify-center transition-all duration-300
                                            {{ $done ? 'bg-primary-600' : 'bg-gray-200' }}">
                                    @if ($done)
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    @endif
                                </div>
                                <span class="text-[11px] font-semibold text-center {{ $done ? 'text-gray-900' : 'text-gray-400' }}">
                                    {{ $stepLabels[$i] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Shipment Tracking --}}
                @if ($order->tracking_number)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $theme === 'ocean' ? 'glass-water-subtle' : 'bg-gray-50' }} rounded-xl px-4 py-3.5">
                        <div>
                            <p class="text-[11px] font-semibold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }}">Tracking Number</p>
                            <p class="text-sm font-mono font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }} mt-0.5">{{ $order->tracking_number }}</p>
                            @if ($order->shippingZone)
                                <p class="text-xs text-gray-500 mt-0.5">{{ $order->shippingZone->name }}</p>
                            @endif
                        </div>
                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold rounded-lg transition shrink-0">
                                Track Parcel
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Info row --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-[11px] font-semibold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} mb-1">Shipping To</p>
                        <p class="font-semibold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $order->customer_name }}</p>
                        <p class="text-gray-500 text-xs mt-0.5">{{ $order->shipping_address }}, {{ $order->city }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-400 mb-1">Payment</p>
                        <p class="font-semibold text-gray-900 capitalize">{{ $order->payment_method ?? 'N/A' }}</p>
                        <span class="text-[11px] font-bold mt-1 inline-block
                            {{ $order->payment_status === 'paid' ? 'text-primary-600' : 'text-red-600' }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </div>
                    @if ($order->shippingZone)
                        <div class="sm:col-span-2 flex items-center justify-between border-t border-gray-100 pt-3">
                            <div>
                                <p class="text-[11px] font-semibold text-gray-400">Delivery</p>
                                <p class="font-semibold text-gray-900 text-sm mt-0.5">{{ $order->shippingZone->name }}</p>
                                @if ($order->weight_kg)
                                    <p class="text-xs text-gray-500">{{ number_format($order->weight_kg, 2) }} kg</p>
                                @endif
                            </div>
                            @if ($order->shipping_cost == 0)
                                <span class="text-xs font-bold text-green-600">Free Shipping</span>
                            @else
                                <span class="text-sm font-bold text-gray-900">৳{{ number_format($order->shipping_cost, 2) }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Items --}}
                <div class="{{ $theme === 'ocean' ? 'border-t border-white/15' : 'border-t border-gray-100' }} pt-5">
                    <h3 class="text-xs font-semibold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} mb-3">Items Ordered</h3>
                    <div class="{{ $theme === 'ocean' ? 'divide-y divide-white/10' : 'divide-y divide-gray-100' }}">
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between py-2.5">
                                <div>
                                    <p class="text-sm font-semibold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">{{ $item->product_name }}</p>
                                    @if ($item->variant_name)
                                        <p class="text-[11px] text-primary-600 font-semibold mt-0.5">{{ $item->variant_name }}</p>
                                    @endif
                                    <p class="text-xs text-gray-400 mt-0.5">Qty {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                                </div>
                                <span class="font-bold text-sm text-gray-900">৳{{ number_format($item->subtotal, 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex items-center justify-between {{ $theme === 'ocean' ? 'border-t border-white/15' : 'border-t border-gray-100' }} pt-4">
                        <span class="text-sm font-bold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }}">Total Paid</span>
                        <span class="text-xl font-extrabold text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>

                {{-- Status History --}}
                @if ($order->statusHistory->isNotEmpty())
                    <div class="{{ $theme === 'ocean' ? 'border-t border-white/15' : 'border-t border-gray-100' }} pt-5">
                        <h3 class="text-xs font-semibold {{ $theme === 'ocean' ? 'text-white/50' : 'text-gray-400' }} mb-3">Status History</h3>
                        <div class="space-y-3">
                            @foreach ($order->statusHistory->sortByDesc('created_at') as $history)
                                <div class="flex items-start gap-3 text-sm">
                                    <div class="w-1.5 h-1.5 rounded-full bg-primary-500 mt-1.5 flex-shrink-0"></div>
                                    <div>
                                        <span class="font-semibold {{ $theme === 'ocean' ? 'text-white' : 'text-gray-900' }} capitalize">{{ $history->status }}</span>
                                        @if ($history->note)
                                            <span class="text-gray-500 text-xs ml-1">– {{ $history->note }}</span>
                                        @endif
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $history->created_at->format('d M Y, h:i A') }}</p>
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

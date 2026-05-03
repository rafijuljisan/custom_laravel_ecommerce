<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Orders</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage and track all customer orders</p>
        </div>
    </div>

    {{-- Flash Message --}}
    @if (session()->has('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $statCards = [
                ['label' => 'Total Orders',  'value' => $stats['total'],      'color' => 'bg-indigo-500',  'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['label' => 'Pending',       'value' => $stats['pending'],    'color' => 'bg-yellow-500', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Processing',    'value' => $stats['processing'], 'color' => 'bg-blue-500',   'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                ['label' => 'Delivered',     'value' => $stats['delivered'],  'color' => 'bg-green-500',  'icon' => 'M5 13l4 4L19 7'],
            ];
        @endphp

        @foreach ($statCards as $card)
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 {{ $card['color'] }} rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            {{-- Search --}}
            <div class="relative flex-1">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Search by order #, name or email..."
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            {{-- Status Filter --}}
            <select wire:model.live="statusFilter"
                class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white min-w-[160px]">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
    </div>

    {{-- Orders Table (desktop) / Cards (mobile) --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Payment</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-4">
                                <span class="text-sm font-semibold text-indigo-600">{{ $order->order_number }}</span>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $order->items->count() }} item(s)</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium text-gray-900">{{ $order->customer_name }}</p>
                                <p class="text-xs text-gray-400">{{ $order->customer_email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <select wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-semibold rounded-lg px-2 py-1.5 border-0 focus:ring-2 focus:ring-indigo-500 cursor-pointer
                                    @if($order->status === 'pending')    bg-yellow-100 text-yellow-800
                                    @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                                    @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                                    @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                                    @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                                    @endif">
                                    <option value="pending"    @selected($order->status === 'pending')>Pending</option>
                                    <option value="processing" @selected($order->status === 'processing')>Processing</option>
                                    <option value="shipped"    @selected($order->status === 'shipped')>Shipped</option>
                                    <option value="delivered"  @selected($order->status === 'delivered')>Delivered</option>
                                    <option value="cancelled"  @selected($order->status === 'cancelled')>Cancelled</option>
                                </select>
                            </td>
                            <td class="px-5 py-4">
                                <select wire:change="updatePaymentStatus({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-semibold rounded-lg px-2 py-1.5 border-0 focus:ring-2 focus:ring-indigo-500 cursor-pointer
                                    @if($order->payment_status === 'paid')     bg-green-100 text-green-800
                                    @elseif($order->payment_status === 'unpaid')   bg-red-100 text-red-800
                                    @elseif($order->payment_status === 'refunded') bg-yellow-100 text-yellow-800
                                    @endif">
                                    <option value="unpaid"   @selected($order->payment_status === 'unpaid')>Unpaid</option>
                                    <option value="paid"     @selected($order->payment_status === 'paid')>Paid</option>
                                    <option value="refunded" @selected($order->payment_status === 'refunded')>Refunded</option>
                                </select>
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-500">
                                {{ $order->created_at->format('d M Y') }}<br>
                                <span class="text-gray-400">{{ $order->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <button wire:click="viewOrder({{ $order->id }})"
                                    class="text-indigo-600 hover:text-indigo-900 text-xs font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                                    View
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <p class="text-gray-400 text-sm">No orders found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($orders as $order)
                <div class="p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-indigo-600">{{ $order->order_number }}</span>
                        <span class="text-sm font-bold text-gray-900">৳{{ number_format($order->total, 2) }}</span>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $order->customer_name }}</p>
                        <p class="text-xs text-gray-400">{{ $order->customer_email }}</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <select wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                            class="text-xs font-semibold rounded-lg px-2 py-1.5 border-0
                            @if($order->status === 'pending')        bg-yellow-100 text-yellow-800
                            @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                            @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                            @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                            @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                            @endif">
                            <option value="pending"    @selected($order->status === 'pending')>Pending</option>
                            <option value="processing" @selected($order->status === 'processing')>Processing</option>
                            <option value="shipped"    @selected($order->status === 'shipped')>Shipped</option>
                            <option value="delivered"  @selected($order->status === 'delivered')>Delivered</option>
                            <option value="cancelled"  @selected($order->status === 'cancelled')>Cancelled</option>
                        </select>
                        <select wire:change="updatePaymentStatus({{ $order->id }}, $event.target.value)"
                            class="text-xs font-semibold rounded-lg px-2 py-1.5 border-0
                            @if($order->payment_status === 'paid')     bg-green-100 text-green-800
                            @elseif($order->payment_status === 'unpaid')   bg-red-100 text-red-800
                            @elseif($order->payment_status === 'refunded') bg-yellow-100 text-yellow-800
                            @endif">
                            <option value="unpaid"   @selected($order->payment_status === 'unpaid')>Unpaid</option>
                            <option value="paid"     @selected($order->payment_status === 'paid')>Paid</option>
                            <option value="refunded" @selected($order->payment_status === 'refunded')>Refunded</option>
                        </select>
                        <button wire:click="viewOrder({{ $order->id }})"
                            class="text-indigo-600 text-xs font-semibold bg-indigo-50 px-3 py-1.5 rounded-lg">
                            View
                        </button>
                    </div>
                    <p class="text-xs text-gray-400">{{ $order->created_at->format('d M Y, h:i A') }}</p>
                </div>
            @empty
                <div class="p-10 text-center text-gray-400 text-sm">No orders found</div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($orders->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    {{-- Order Detail Modal --}}
    @if ($selectedOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             wire:click.self="closeOrder()">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                {{-- Modal Header --}}
                <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between rounded-t-2xl">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $selectedOrder->order_number }}</h2>
                        <p class="text-xs text-gray-400">{{ $selectedOrder->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <button wire:click="closeOrder()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Status Badges --}}
                    <div class="flex flex-wrap gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($selectedOrder->status === 'pending')        bg-yellow-100 text-yellow-800
                            @elseif($selectedOrder->status === 'processing') bg-blue-100 text-blue-800
                            @elseif($selectedOrder->status === 'shipped')    bg-purple-100 text-purple-800
                            @elseif($selectedOrder->status === 'delivered')  bg-green-100 text-green-800
                            @elseif($selectedOrder->status === 'cancelled')  bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($selectedOrder->status) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($selectedOrder->payment_status === 'paid')     bg-green-100 text-green-800
                            @elseif($selectedOrder->payment_status === 'unpaid')   bg-red-100 text-red-800
                            @elseif($selectedOrder->payment_status === 'refunded') bg-yellow-100 text-yellow-800
                            @endif">
                            {{ ucfirst($selectedOrder->payment_status) }}
                        </span>
                    </div>

                    {{-- Customer Info --}}
                    <div class="bg-gray-50 rounded-xl p-4 space-y-2">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Customer Details</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                            <div><span class="text-gray-400">Name:</span> <span class="font-medium text-gray-900">{{ $selectedOrder->customer_name }}</span></div>
                            <div><span class="text-gray-400">Email:</span> <span class="font-medium text-gray-900">{{ $selectedOrder->customer_email }}</span></div>
                            <div><span class="text-gray-400">Phone:</span> <span class="font-medium text-gray-900">{{ $selectedOrder->customer_phone ?? '—' }}</span></div>
                            <div><span class="text-gray-400">City:</span> <span class="font-medium text-gray-900">{{ $selectedOrder->city }}</span></div>
                        </div>
                        <div class="text-sm pt-1">
                            <span class="text-gray-400">Address:</span>
                            <span class="font-medium text-gray-900">{{ $selectedOrder->shipping_address }}</span>
                        </div>
                    </div>

                    {{-- Order Items --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Order Items</h3>
                        <div class="space-y-2">
                            @foreach ($selectedOrder->items as $item)
                                <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $item->product_name }}</p>
                                        @if ($item->variant_name)
                                            <p class="text-xs text-gray-400">{{ $item->variant_name }}</p>
                                        @endif
                                        <p class="text-xs text-gray-400">Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                                    </div>
                                    <span class="text-sm font-bold text-gray-900">৳{{ number_format($item->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Order Totals --}}
                    <div class="border-t border-gray-100 pt-4 space-y-2">
                        <div class="flex justify-between text-sm text-gray-500">
                            <span>Subtotal</span>
                            <span>৳{{ number_format($selectedOrder->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-500">
                            <span>Shipping</span>
                            <span>৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-bold text-gray-900 pt-2 border-t border-gray-100">
                            <span>Total</span>
                            <span>৳{{ number_format($selectedOrder->total, 2) }}</span>
                        </div>
                    </div>

                    @if ($selectedOrder->notes)
                        <div class="bg-yellow-50 rounded-xl p-4 text-sm text-yellow-800">
                            <span class="font-semibold">Note:</span> {{ $selectedOrder->notes }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

</div>

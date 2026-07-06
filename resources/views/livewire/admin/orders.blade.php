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
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        @php
            $statCards = [
                [
                    'label'  => 'Total Orders',
                    'value'  => $stats['total'],
                    'color'  => 'bg-gray-800',
                    'icon'   => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                    'active' => $statusFilter === '' && ! $flaggedOnly,
                    'ring'   => 'ring-gray-200',
                    'border' => 'hover:border-gray-300',
                    'click'  => "\$set('statusFilter', ''); \$set('flaggedOnly', false)",
                ],
                [
                    'label'  => 'Pending',
                    'value'  => $stats['pending'],
                    'color'  => 'bg-amber-500',
                    'icon'   => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'active' => $statusFilter === 'pending',
                    'ring'   => 'ring-amber-100',
                    'border' => 'hover:border-amber-300',
                    'click'  => "\$set('statusFilter', '" . ($statusFilter === 'pending' ? '' : 'pending') . "'); \$set('flaggedOnly', false)",
                ],
                [
                    'label'  => 'Processing',
                    'value'  => $stats['processing'],
                    'color'  => 'bg-primary-500',
                    'icon'   => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                    'active' => $statusFilter === 'processing',
                    'ring'   => 'ring-primary-100',
                    'border' => 'hover:border-primary-300',
                    'click'  => "\$set('statusFilter', '" . ($statusFilter === 'processing' ? '' : 'processing') . "'); \$set('flaggedOnly', false)",
                ],
                [
                    'label'  => 'Delivered',
                    'value'  => $stats['delivered'],
                    'color'  => 'bg-green-500',
                    'icon'   => 'M5 13l4 4L19 7',
                    'active' => $statusFilter === 'delivered',
                    'ring'   => 'ring-green-100',
                    'border' => 'hover:border-green-300',
                    'click'  => "\$set('statusFilter', '" . ($statusFilter === 'delivered' ? '' : 'delivered') . "'); \$set('flaggedOnly', false)",
                ],
                [
                    'label'  => 'Flagged for Review',
                    'value'  => $stats['flagged'],
                    'color'  => 'bg-red-500',
                    'icon'   => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                    'active' => $flaggedOnly,
                    'ring'   => 'ring-red-100',
                    'border' => 'hover:border-red-300',
                    'click'  => "\$set('flaggedOnly', " . ($flaggedOnly ? 'false' : 'true') . "); \$set('statusFilter', '')",
                ],
            ];
        @endphp

        @foreach ($statCards as $card)
            <button type="button" wire:click="{{ $card['click'] }}"
                    class="bg-white rounded-2xl p-5 border shadow-sm flex items-center gap-4 text-left transition
                           {{ $card['active']
                               ? 'border-transparent ring-2 ' . $card['ring']
                               : 'border-gray-100 ' . $card['border'] }}">
                <div class="w-12 h-12 {{ $card['color'] }} rounded-xl flex items-center justify-center flex-shrink-0 shadow-inner">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $card['label'] }}</p>
                    <p class="text-2xl font-black text-gray-900">{{ $card['value'] }}</p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by order #, name or email..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>

            <select wire:model.live="statusFilter" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 min-w-[160px]">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>

            <label class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer">
                <input type="checkbox" wire:model.live="flaggedOnly"
                       class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                <span class="text-sm font-semibold text-gray-700 whitespace-nowrap">Flagged only</span>
            </label>
        </div>
    </div>

    {{-- Bulk Action Bar (shown when orders are selected) --}}
    @if (count($selectedOrders) > 0)
        <div class="bg-primary-50 border border-primary-200 rounded-2xl px-5 py-3 flex flex-col sm:flex-row items-start sm:items-center gap-3" x-data>
            <span class="text-sm font-bold text-primary-700">{{ count($selectedOrders) }} order(s) selected</span>

            <div class="flex items-center gap-2 flex-1">
                <select wire:model="bulkStatus"
                    class="px-4 py-2 rounded-xl border border-primary-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white min-w-[160px]">
                    <option value="">Set status to...</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>

                <button wire:click="applyBulkStatus"
                    class="px-5 py-2 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm">
                    Apply
                </button>

                <button wire:click="$set('selectedOrders', []); $set('selectAll', false)"
                    class="px-4 py-2 bg-white border border-gray-200 text-gray-600 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                    Clear
                </button>
            </div>
        </div>
    @endif

    {{-- Orders Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50/50">
                        {{-- Select All --}}
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Order</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Payment</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        {{-- ADD after the Date <th> --}}
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Fraud</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Courier</th>
                        <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-gray-50 transition-colors {{ in_array($order->id, $selectedOrders) ? 'bg-primary-50/30' : '' }}">
                            {{-- Row Checkbox --}}
                            <td class="px-4 py-4">
                                <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="text-sm font-black text-gray-900">#{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>

                                    {{-- SNIPPET B: Tracking Badge Integration --}}
                                    @if ($order->tracking_number)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100 rounded-md uppercase tracking-wide">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/>
                                            </svg>
                                            {{ $order->tracking_number }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-400 font-medium mt-1">{{ $order->items->count() }} item(s)</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                <p class="text-xs text-gray-500">{{ $order->customer_email }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <select wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-bold rounded-lg px-2 py-1.5 border-0 focus:ring-2 focus:ring-primary-500 cursor-pointer uppercase tracking-wide
                                    @if($order->status === 'pending')        bg-amber-100 text-amber-800
                                    @elseif($order->status === 'processing') bg-primary-100 text-primary-800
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
                            <td class="px-6 py-4">
                                <select wire:change="updatePaymentStatus({{ $order->id }}, $event.target.value)"
                                    class="text-xs font-bold rounded-lg px-2 py-1.5 border-0 focus:ring-2 focus:ring-primary-500 cursor-pointer uppercase tracking-wide
                                    @if($order->payment_status === 'paid')     bg-green-100 text-green-800
                                    @elseif($order->payment_status === 'unpaid')   bg-red-100 text-red-800
                                    @elseif($order->payment_status === 'refunded') bg-gray-200 text-gray-800
                                    @endif">
                                    <option value="unpaid"   @selected($order->payment_status === 'unpaid')>Unpaid</option>
                                    <option value="paid"     @selected($order->payment_status === 'paid')>Paid</option>
                                    <option value="refunded" @selected($order->payment_status === 'refunded')>Refunded</option>
                                </select>
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-gray-500">
                                {{ $order->created_at->format('d M Y') }}<br>
                                <span class="text-gray-400">{{ $order->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    @if ($order->fraud_status === 'fraud')
                                        <span class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold bg-red-100 text-red-700 rounded-lg uppercase">
                                            🚨 Fraud
                                        </span>
                                    @elseif ($order->fraud_status === 'suspicious')
                                        <span class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-lg uppercase">
                                            ⚠️ Suspect
                                        </span>
                                    @elseif ($order->fraud_status === 'safe')
                                        <span class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold bg-green-100 text-green-700 rounded-lg uppercase">
                                            ✅ Safe
                                        </span>
                                    @else
                                        <button wire:click="runFraudCheck({{ $order->id }})"
                                            class="text-[10px] font-bold text-gray-500 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                            Check
                                        </button>
                                    @endif

                                    @if ($order->fraud_status !== 'fraud')
                                        <button wire:click="markAsFraud({{ $order->id }})"
                                            wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                                            class="text-[10px] font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                            🚫 Mark Fraud
                                        </button>
                                    @endif

                                    @if ($order->is_flagged)
                                        <span class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-bold bg-red-50 text-red-600 border border-red-200 rounded-lg uppercase"
                                              title="{{ is_array($order->flag_reasons) ? implode(' | ', $order->flag_reasons) : '' }}">
                                            🚩 Flagged
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if ($order->courier)
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center px-2 py-1 text-[10px] font-bold bg-indigo-100 text-indigo-700 rounded-lg uppercase">
                                            {{ $order->courier }}
                                        </span>
                                        @if ($order->courier_status)
                                            <span class="text-[10px] text-gray-400 font-medium">{{ $order->courier_status }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-[10px] text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button wire:click="viewOrder({{ $order->id }})"
                                    class="text-primary-600 hover:text-white text-xs font-bold bg-primary-50 hover:bg-primary-600 px-4 py-2 rounded-xl transition shadow-sm">
                                    View / Edit
                                </button>
                                <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                                    class="ml-2 text-indigo-600 hover:text-white text-xs font-bold bg-indigo-50 hover:bg-indigo-600 px-4 py-2 rounded-xl transition shadow-sm">
                                    Invoice
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center text-gray-500 font-medium">No orders match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    {{-- Order Detail & Edit Modal --}}
    @if ($selectedOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeOrder()"></div>

            <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">

                {{-- Header --}}
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <div>
                        <h2 class="text-lg font-black text-gray-900">Order #{{ $selectedOrder->order_number ?? str_pad($selectedOrder->id, 6, '0', STR_PAD_LEFT) }}</h2>
                        <p class="text-xs text-gray-500 font-medium">{{ $selectedOrder->created_at->format('F d, Y - h:i A') }}</p>
                    </div>
                    <button wire:click="closeOrder()" class="text-gray-400 hover:text-gray-900 bg-white p-2 rounded-xl border border-gray-200 shadow-sm transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body (Scrollable) --}}
                <div class="overflow-y-auto p-6 flex-1">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

                        {{-- Left: Customer Edit Form --}}
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Customer Details
                            </h3>
                            <form wire:submit="updateOrderDetails" class="space-y-4 bg-gray-50 rounded-2xl p-5 border border-gray-100">
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                                        <input type="text" wire:model="edit_name" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email</label>
                                        <input type="email" wire:model="edit_email" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                                        <input type="text" wire:model="edit_phone" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                                        <textarea wire:model="edit_address" rows="2" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg resize-none"></textarea>
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                                        <input type="text" wire:model="edit_city" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Postal Code</label>
                                        <input type="text" wire:model="edit_postal" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">
                                    </div>
                                </div>
                                <button type="submit" class="w-full py-2 bg-gray-900 text-white text-xs font-bold rounded-lg hover:bg-gray-800 transition shadow-sm">Save Details</button>
                            </form>

                            {{-- SNIPPET A: Tracking Information Integration --}}
                            <div class="border-t border-gray-100 pt-6 mt-6">

                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                    </svg>
                                    Shipment Tracking
                                </h4>

                                {{-- Current tracking badge (read-only display) --}}
                                @if ($selectedOrder->tracking_number)
                                    <div class="mb-4 flex items-center gap-3 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                                        <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-blue-800 uppercase tracking-wide">Active Tracking</p>
                                            <p class="text-sm font-mono font-bold text-blue-900 mt-0.5 truncate">{{ $selectedOrder->tracking_number }}</p>
                                        </div>
                                        @if ($selectedOrder->tracking_url)
                                            <a href="{{ $selectedOrder->tracking_url }}"
                                               target="_blank"
                                               class="flex-shrink-0 text-xs font-bold text-blue-600 hover:text-blue-800 underline transition">
                                                Track →
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="space-y-4">

                                    {{-- Tracking number input --}}
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                                            Tracking Number
                                        </label>
                                        <input type="text"
                                               wire:model="edit_tracking_number"
                                               placeholder="e.g. SA123456789BD"
                                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-mono
                                                      focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                        @error('edit_tracking_number')
                                            <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    {{-- Courier tracking URL input --}}
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                                            Courier Tracking URL
                                            <span class="text-gray-400 font-normal normal-case ml-1">(optional — shown as a clickable link to customer)</span>
                                        </label>
                                        <input type="url"
                                               wire:model="edit_tracking_url"
                                               placeholder="https://courier.com/track/SA123456789BD"
                                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm
                                                      focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 focus:bg-white transition">
                                        @error('edit_tracking_url')
                                            <p class="text-red-500 text-xs mt-1 font-medium">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    {{-- Save tracking button --}}
                                    <div class="flex items-center justify-between pt-1">
                                        <p class="text-xs text-gray-400 font-medium">
                                            💡 Saving a tracking number will automatically mark this order as <strong>Shipped</strong>
                                            (if not already shipped/delivered).
                                        </p>
                                        <button wire:click="updateTracking"
                                                class="ml-4 flex-shrink-0 inline-flex items-center gap-2 px-5 py-2.5
                                                       bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold
                                                       rounded-xl transition shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Save Tracking
                                        </button>
                                    </div>

                                </div>
                            </div>

                            {{-- ── Shipping Zone (read-only info) ──────────────────────────── --}}
                            @if ($selectedOrder->shippingZone)
                                <div class="border-t border-gray-100 pt-5 mt-5">
                                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Shipping Zone</h4>
                                    <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                                        <div>
                                            <p class="text-sm font-bold text-gray-900">{{ $selectedOrder->shippingZone->name }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                Weight: {{ number_format($selectedOrder->weight_kg, 2) }} kg
                                            </p>
                                        </div>
                                        <span class="text-sm font-extrabold text-gray-900">
                                            ৳{{ number_format($selectedOrder->shipping_cost, 2) }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            {{-- Status History --}}
                            @if ($selectedOrder->statusHistory->isNotEmpty())
                                <div class="mt-6">
                                    <h3 class="text-sm font-bold text-gray-900 mb-3 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        Status History
                                    </h3>
                                    <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 space-y-3">
                                        @foreach ($selectedOrder->statusHistory->sortByDesc('created_at') as $history)
                                            <div class="flex items-start gap-3 text-sm">
                                                <div class="w-2 h-2 rounded-full bg-primary-400 mt-1.5 flex-shrink-0"></div>
                                                <div>
                                                    <span class="font-bold text-gray-800 capitalize">{{ $history->status }}</span>
                                                    @if($history->note)
                                                        <span class="text-gray-400 text-xs ml-1">– {{ $history->note }}</span>
                                                    @endif
                                                    <p class="text-xs text-gray-400">{{ $history->created_at->format('d M Y, h:i A') }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Right: Items & Totals --}}
                        <div class="space-y-6">
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    Purchased Items
                                </h3>
                                <div class="space-y-3 bg-white border border-gray-100 rounded-2xl p-2">
                                    @foreach ($selectedOrder->items as $item)
                                        <div class="flex items-center justify-between bg-gray-50/50 rounded-xl px-4 py-3 border border-gray-50">
                                            <div>
                                                <p class="text-sm font-bold text-gray-800">{{ $item->product_name }}</p>
                                                @if ($item->variant_name)
                                                    <p class="text-[11px] font-bold text-primary-600 uppercase tracking-wide mt-0.5">{{ $item->variant_name }}</p>
                                                @endif
                                                <p class="text-xs font-medium text-gray-500 mt-1">Qty: {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                                            </div>
                                            <span class="text-sm font-black text-gray-900">৳{{ number_format($item->subtotal, 2) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="bg-gray-900 text-white rounded-2xl p-5 shadow-lg">
                                <div class="space-y-2 mb-3">
                                    <div class="flex justify-between text-sm text-gray-400 font-medium">
                                        <span>Subtotal</span>
                                        <span class="text-white">৳{{ number_format($selectedOrder->subtotal, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm text-gray-400 font-medium">
                                        <span>Shipping</span>
                                        <span class="text-white">৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                                    </div>
                                </div>
                                <div class="flex justify-between items-end border-t border-gray-700 pt-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Paid</span>
                                    <span class="text-2xl font-black text-primary-400">৳{{ number_format($selectedOrder->total, 2) }}</span>
                                </div>
                            </div>

                            @if ($selectedOrder->notes)
                                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-900">
                                    <span class="font-bold block mb-1">Customer Note:</span> {{ $selectedOrder->notes }}
                                </div>
                            @endif

                            {{-- Layer 9: Flagged for Review Panel --}}
                            @if ($selectedOrder->is_flagged)
                                <div class="bg-red-50 border border-red-200 rounded-2xl p-5">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider flex items-center gap-1">
                                            🚩 Flagged for Review
                                        </h4>
                                        <button wire:click="unflagOrder({{ $selectedOrder->id }})"
                                            wire:loading.attr="disabled"
                                            class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                            Clear Flag
                                        </button>
                                    </div>
                                    @if (is_array($selectedOrder->flag_reasons) && count($selectedOrder->flag_reasons) > 0)
                                        <ul class="space-y-1.5">
                                            @foreach ($selectedOrder->flag_reasons as $reason)
                                                <li class="text-xs text-red-700 flex items-start gap-1.5">
                                                    <span class="mt-0.5">•</span>
                                                    <span>{{ $reason }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="text-xs text-red-700">No specific reason recorded.</p>
                                    @endif
                                </div>
                            @endif

                            {{-- Fraud Check Panel --}}
                            <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1">
                                        🔍 Courier Fraud Check
                                    </h4>
                                    <div class="flex items-center gap-2">
                                        @if ($selectedOrder->fraud_status !== 'fraud')
                                            <button wire:click="markAsFraud({{ $selectedOrder->id }})"
                                                wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                                                wire:loading.attr="disabled"
                                                class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition disabled:opacity-50">
                                                🚫 Mark Fraud
                                            </button>
                                        @else
                                            <button wire:click="markAsSafe({{ $selectedOrder->id }})"
                                                wire:loading.attr="disabled"
                                                class="text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-1.5 rounded-lg transition disabled:opacity-50">
                                                ✅ Mark Safe
                                            </button>
                                        @endif
                                        <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                            wire:loading.attr="disabled"
                                            class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition disabled:opacity-50">
                                            <span wire:loading.remove wire:target="runFraudCheck({{ $selectedOrder->id }})">Re-check</span>
                                            <span wire:loading wire:target="runFraudCheck({{ $selectedOrder->id }})">Checking...</span>
                                        </button>
                                    </div>
                                </div>

                                @if ($selectedOrder->fraud_status)

                                    {{-- Status Badge --}}
                                    @php
                                        $fs = $selectedOrder->fraud_status;
                                        $badgeClass = match($fs) {
                                            'fraud'       => 'bg-red-100 text-red-700 border-red-200',
                                            'suspicious'  => 'bg-amber-100 text-amber-700 border-amber-200',
                                            'safe'        => 'bg-green-100 text-green-700 border-green-200',
                                            default       => 'bg-gray-100 text-gray-500 border-gray-200',
                                        };
                                        $icon = match($fs) {
                                            'fraud'      => '🚨',
                                            'suspicious' => '⚠️',
                                            'safe'       => '✅',
                                            default      => '❓',
                                        };
                                    @endphp

                                    <div class="flex items-center justify-between rounded-xl px-4 py-3 border {{ $badgeClass }} mb-4">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xl">{{ $icon }}</span>
                                            <div>
                                                <p class="text-sm font-black capitalize">{{ ucfirst($fs) }}</p>
                                                @if ($selectedOrder->fraud_checked_at)
                                                    <p class="text-[11px] opacity-70">{{ $selectedOrder->fraud_checked_at->diffForHumans() }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($selectedOrder->fraud_score !== null)
                                            <div class="text-right">
                                                <p class="text-xs font-bold opacity-60 uppercase">Cancel Rate</p>
                                                <p class="text-lg font-black">{{ number_format($selectedOrder->fraud_score, 1) }}%</p>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Per-Courier Breakdown --}}
                                    @php
                                        $rawData   = $selectedOrder->fraud_data ?? [];
                                        $couriers  = ['steadfast','pathao','redx','paperfly','carrybee'];
                                    @endphp

                                    <div class="space-y-2">
                                        @foreach ($couriers as $courier)
                                            @if (isset($rawData[$courier]) && !isset($rawData[$courier]['error']))
                                                @php $cd = $rawData[$courier]; @endphp
                                                <div class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 border border-gray-100">
                                                    <span class="text-xs font-bold text-gray-600 capitalize">{{ $courier }}</span>
                                                    <div class="flex items-center gap-3 text-xs font-medium">
                                                        <span class="text-green-600">✓ {{ $cd['success'] ?? 0 }}</span>
                                                        <span class="text-red-500">✗ {{ $cd['cancel'] ?? 0 }}</span>
                                                        <span class="text-gray-400">/ {{ $cd['total'] ?? 0 }}</span>
                                                        <span class="font-bold text-gray-700 w-12 text-right">
                                                            {{ number_format($cd['success_ratio'] ?? 0, 0) }}%
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>

                                @else
                                    <div class="text-center py-4">
                                        <p class="text-xs text-gray-400 mb-3">Not checked yet</p>
                                        <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                            wire:loading.attr="disabled"
                                            class="text-xs font-bold bg-gray-900 text-white px-4 py-2 rounded-lg hover:bg-gray-800 transition">
                                            Run Fraud Check
                                        </button>
                                    </div>
                                @endif
                            </div>
                            {{-- Courier Booking Panel --}}
                            <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm">
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center gap-2">
                                    🚚 Book Shipment
                                </h4>

                                @if ($selectedOrder->courier)
                                    {{-- Already booked --}}
                                    <div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3 mb-4">
                                        <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Booked via {{ ucfirst($selectedOrder->courier) }}</p>
                                        <p class="text-sm font-mono font-bold text-indigo-900">{{ $selectedOrder->consignment_id }}</p>
                                        @if ($selectedOrder->courier_status)
                                            <p class="text-xs text-gray-500 mt-1">Status: <span class="font-bold">{{ $selectedOrder->courier_status }}</span></p>
                                        @endif
                                    </div>

                                    <button wire:click="syncCourierStatus({{ $selectedOrder->id }})"
                                        wire:loading.attr="disabled"
                                        class="w-full py-2 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition">
                                        <span wire:loading.remove wire:target="syncCourierStatus({{ $selectedOrder->id }})">↻ Sync Status from Courier</span>
                                        <span wire:loading wire:target="syncCourierStatus({{ $selectedOrder->id }})">Syncing...</span>
                                    </button>
                                @else
                                    {{-- Courier selector --}}
                                    <div class="grid grid-cols-3 gap-2 mb-4">
                                        @foreach ([
                                            ['steadfast', '⚡', 'Steadfast'],
                                            ['redx',      '📦', 'RedX'],
                                            ['pathao',    '🛵', 'Pathao'],
                                        ] as [$val, $icon, $label])
                                            <label class="cursor-pointer">
                                                <input type="radio" wire:model="selectedCourier" value="{{ $val }}" class="sr-only">
                                                <div class="text-center border-2 rounded-xl py-3 px-2 transition
                                                    {{ $selectedCourier === $val
                                                        ? 'border-indigo-500 bg-indigo-50'
                                                        : 'border-gray-100 hover:border-indigo-200' }}">
                                                    <span class="text-xl block">{{ $icon }}</span>
                                                    <span class="text-[11px] font-bold {{ $selectedCourier === $val ? 'text-indigo-700' : 'text-gray-500' }}">
                                                        {{ $label }}
                                                    </span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    @if ($selectedCourier === 'pathao')
                                        <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mb-3">
                                            ⚠️ Pathao requires pre-configured store/city/zone IDs in <code>.env</code>
                                            and one-time <code>php artisan set:pathao-courier</code> setup.
                                        </p>
                                    @endif

                                    <button wire:click="bookShipment({{ $selectedOrder->id }})"
                                        wire:loading.attr="disabled"
                                        class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-50">
                                        <span wire:loading.remove wire:target="bookShipment({{ $selectedOrder->id }})">
                                            Book with {{ ucfirst($selectedCourier) }}
                                        </span>
                                        <span wire:loading wire:target="bookShipment({{ $selectedOrder->id }})">
                                            Booking...
                                        </span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

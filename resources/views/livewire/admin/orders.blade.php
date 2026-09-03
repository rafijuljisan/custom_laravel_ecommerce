<div class="space-y-5">

    {{-- ============================================================
         Page Header
    ============================================================ --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Orders</h1>
            <p class="text-sm text-gray-500 mt-0.5">Manage and track all customer orders</p>
        </div>
    </div>

    {{-- Flash Message --}}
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
             x-data x-init="setTimeout(() => $el.remove(), 5000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- ============================================================
         Main Tabs
    ============================================================ --}}
    <div class="flex gap-1 bg-white rounded-2xl border border-gray-100 shadow-sm p-1.5 w-fit">
        <button type="button" wire:click="$set('mainTab', 'orders')"
            class="px-4 py-2 text-sm font-bold rounded-xl transition
                   {{ $mainTab === 'orders' ? 'bg-primary-600 text-white' : 'text-gray-500 hover:bg-gray-50' }}">
            Orders
        </button>
        <button type="button" wire:click="$set('mainTab', 'incomplete')"
            class="px-4 py-2 text-sm font-bold rounded-xl transition flex items-center gap-1.5
                   {{ $mainTab === 'incomplete' ? 'bg-primary-600 text-white' : 'text-gray-500 hover:bg-gray-50' }}">
            Incomplete Orders
            @if ($stats['incomplete'] > 0)
                <span class="text-[10px] font-black px-1.5 py-0.5 rounded-full
                             {{ $mainTab === 'incomplete' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700' }}">
                    {{ $stats['incomplete'] }}
                </span>
            @endif
        </button>
    </div>

    @if ($mainTab === 'orders')

    {{-- ============================================================
         Stats — horizontal scroll-snap strip on mobile, grid on desktop
    ============================================================ --}}
    @php
        $statCards = [
            ['key' => 'total',      'label' => 'Total',      'value' => $stats['total'],      'color' => 'bg-gray-800',    'ring' => 'ring-gray-200',    'active' => $statusFilter === '' && ! $flaggedOnly, 'click' => "\$set('statusFilter', ''); \$set('flaggedOnly', false)"],
            ['key' => 'pending',    'label' => 'Pending',     'value' => $stats['pending'],     'color' => 'bg-amber-500',   'ring' => 'ring-amber-200',   'active' => $statusFilter === 'pending',    'click' => "\$set('statusFilter', '" . ($statusFilter === 'pending' ? '' : 'pending') . "'); \$set('flaggedOnly', false)"],
            ['key' => 'processing', 'label' => 'Processing',  'value' => $stats['processing'],  'color' => 'bg-primary-500', 'ring' => 'ring-primary-200', 'active' => $statusFilter === 'processing', 'click' => "\$set('statusFilter', '" . ($statusFilter === 'processing' ? '' : 'processing') . "'); \$set('flaggedOnly', false)"],
            ['key' => 'delivered',  'label' => 'Delivered',   'value' => $stats['delivered'],   'color' => 'bg-green-500',   'ring' => 'ring-green-200',   'active' => $statusFilter === 'delivered',  'click' => "\$set('statusFilter', '" . ($statusFilter === 'delivered' ? '' : 'delivered') . "'); \$set('flaggedOnly', false)"],
            ['key' => 'flagged',    'label' => 'Flagged',     'value' => $stats['flagged'],     'color' => 'bg-red-500',     'ring' => 'ring-red-200',     'active' => $flaggedOnly,                   'click' => "\$set('flaggedOnly', " . ($flaggedOnly ? 'false' : 'true') . "); \$set('statusFilter', '')"],
        ];
    @endphp

    <div class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 lg:grid-cols-5 snap-x snap-mandatory sm:snap-none hide-scrollbar">
        @foreach ($statCards as $card)
            <button type="button" wire:click="{{ $card['click'] }}"
                    class="snap-start shrink-0 w-[42vw] sm:w-auto bg-white rounded-2xl p-4 border shadow-sm flex items-center gap-3 text-left transition
                           {{ $card['active'] ? 'border-transparent ring-2 ' . $card['ring'] : 'border-gray-100 hover:border-gray-300' }}">
                <div class="w-2.5 h-2.5 rounded-full {{ $card['color'] }} shrink-0"></div>
                <div class="min-w-0">
                    <p class="text-[11px] text-gray-500 font-bold uppercase tracking-wide truncate">{{ $card['label'] }}</p>
                    <p class="text-xl font-black text-gray-900">{{ $card['value'] }}</p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ============================================================
         Filters
    ============================================================ --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search order #, name, or email"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>

            <div class="flex gap-2">
                <select wire:model.live="statusFilter" class="flex-1 sm:flex-none px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-gray-50 sm:min-w-[150px]">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>

                <label class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer whitespace-nowrap">
                    <input type="checkbox" wire:model.live="flaggedOnly"
                           class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                    <span class="text-sm font-semibold text-gray-700 hidden sm:inline">Flagged</span>
                    <span class="text-sm font-semibold text-gray-700 sm:hidden">🚩</span>
                </label>
            </div>
        </div>
    </div>

    {{-- ============================================================
         Bulk Action Bar
    ============================================================ --}}
    @if (count($selectedOrders) > 0)
        <div class="bg-primary-50 border border-primary-200 rounded-2xl px-4 py-3 flex flex-wrap items-center gap-2.5">
            <span class="text-sm font-bold text-primary-700 whitespace-nowrap">{{ count($selectedOrders) }} selected</span>

            <select wire:model="bulkStatus"
                class="px-3 py-2 rounded-xl border border-primary-200 text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white flex-1 min-w-[130px]">
                <option value="">Set status to...</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>

            <button wire:click="applyBulkStatus"
                class="px-4 py-2 bg-primary-600 text-white text-sm font-bold rounded-xl hover:bg-primary-700 transition shadow-sm">
                Apply
            </button>

            <button wire:click="$set('selectedOrders', []); $set('selectAll', false)"
                class="px-3 py-2 bg-white border border-gray-200 text-gray-500 text-sm font-bold rounded-xl hover:bg-gray-50 transition">
                Clear
            </button>
        </div>
    @endif

    {{-- ============================================================
         MOBILE / TABLET — Card list (< lg)
    ============================================================ --}}
    <div class="lg:hidden space-y-3">
        @forelse ($orders as $order)
            <div class="bg-white rounded-2xl border shadow-sm p-4
                        {{ in_array($order->id, $selectedOrders) ? 'border-primary-300 ring-1 ring-primary-100' : 'border-gray-100' }}">

                <div class="flex items-start gap-3">
                    <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                        class="w-4 h-4 mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-black text-gray-900 truncate">
                                    #{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                                </p>
                                <p class="text-xs text-gray-500 truncate">{{ $order->customer_name }}</p>
                            </div>
                            <span class="text-sm font-bold text-primary-600 shrink-0">৳{{ number_format($order->total, 2) }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wide
                                @if($order->status === 'pending')        bg-amber-100 text-amber-800
                                @elseif($order->status === 'processing') bg-primary-100 text-primary-800
                                @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                                @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                                @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($order->status) }}
                            </span>
                            <span class="text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wide
                                @if($order->payment_status === 'paid')     bg-green-100 text-green-800
                                @elseif($order->payment_status === 'unpaid')   bg-red-100 text-red-800
                                @else bg-gray-200 text-gray-700 @endif">
                                {{ ucfirst($order->payment_status) }}
                            </span>
                            @if ($order->is_flagged)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-50 text-red-600 border border-red-200">🚩 Flagged</span>
                            @endif
                            @if ($order->courier)
                                <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-indigo-100 text-indigo-700 uppercase">{{ $order->courier }}</span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between mt-3 text-xs text-gray-400 font-medium">
                            <span>{{ $order->items->count() }} item(s) · {{ $order->created_at->format('d M, h:i A') }}</span>
                        </div>

                        <div class="flex gap-2 mt-3">
                            <button wire:click="viewOrder({{ $order->id }})"
                                class="flex-1 text-primary-600 text-xs font-bold bg-primary-50 active:bg-primary-100 px-3 py-2.5 rounded-xl transition">
                                View / Edit
                            </button>
                            <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                                class="flex-1 text-center text-indigo-600 text-xs font-bold bg-indigo-50 active:bg-indigo-100 px-3 py-2.5 rounded-xl transition">
                                Invoice
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                No orders match your filters.
            </div>
        @endforelse
    </div>

    {{-- ============================================================
         DESKTOP — Table (lg and up)
    ============================================================ --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50/50">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Order</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Customer</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Total</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Payment</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Flags</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Courier</th>
                        <th class="px-5 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-gray-50 transition-colors {{ in_array($order->id, $selectedOrders) ? 'bg-primary-50/30' : '' }}">
                            <td class="px-4 py-4">
                                <input type="checkbox" wire:model.live="selectedOrders" value="{{ $order->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-black text-gray-900">#{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>
                                @if ($order->tracking_number)
                                    <span class="block text-[10px] font-bold text-blue-700 mt-0.5">{{ $order->tracking_number }}</span>
                                @endif
                                <p class="text-xs text-gray-400 font-medium mt-0.5">{{ $order->items->count() }} item(s)</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                <p class="text-xs text-gray-500">{{ $order->customer_email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-sm font-bold text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                            </td>
                            <td class="px-5 py-4">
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
                            <td class="px-5 py-4">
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
                            <td class="px-5 py-4 text-xs font-medium text-gray-500">
                                {{ $order->created_at->format('d M Y') }}<br>
                                <span class="text-gray-400">{{ $order->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-col gap-1">
                                    @if ($order->fraud_status === 'fraud')
                                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-100 text-red-700 uppercase w-fit">🚨 Fraud</span>
                                    @elseif ($order->fraud_status === 'suspicious')
                                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-amber-100 text-amber-700 uppercase w-fit">⚠️ Suspect</span>
                                    @elseif ($order->fraud_status === 'safe')
                                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-green-100 text-green-700 uppercase w-fit">✅ Safe</span>
                                    @endif
                                    @if ($order->is_flagged)
                                        <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-red-50 text-red-600 border border-red-200 uppercase w-fit">🚩 Flagged</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($order->courier)
                                    <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-indigo-100 text-indigo-700 uppercase">{{ $order->courier }}</span>
                                    @if ($order->courier_status)
                                        <span class="block text-[10px] text-gray-400 font-medium mt-1">{{ $order->courier_status }}</span>
                                    @endif
                                @else
                                    <span class="text-[10px] text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <button wire:click="viewOrder({{ $order->id }})"
                                    class="text-primary-600 hover:text-white text-xs font-bold bg-primary-50 hover:bg-primary-600 px-3.5 py-2 rounded-xl transition">
                                    View
                                </button>
                                <a href="{{ route('orders.invoice', $order->id) }}" target="_blank"
                                    class="ml-1.5 text-indigo-600 hover:text-white text-xs font-bold bg-indigo-50 hover:bg-indigo-600 px-3.5 py-2 rounded-xl transition inline-block">
                                    Invoice
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-16 text-center text-gray-500 font-medium">No orders match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->hasPages())
        <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
            {{ $orders->links() }}
        </div>
    @endif

    @endif

    {{-- ============================================================
         INCOMPLETE ORDERS TAB
    ============================================================ --}}
    @if ($mainTab === 'incomplete')
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3 sm:p-4">
            <div class="relative">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="incompleteSearch" placeholder="Search by name or phone"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
            </div>
        </div>

        <div class="space-y-3">
            @forelse ($incompleteOrders as $io)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-sm font-black text-gray-900">{{ $io->name }}</p>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 uppercase">{{ str_replace('_', ' ', $io->source) }}</span>
                                @if ($io->attempts > 1)
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-700">{{ $io->attempts }}× attempts</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $io->phone }} @if($io->email) · {{ $io->email }} @endif</p>
                            @if ($io->shipping_address)
                                <p class="text-xs text-gray-400 mt-1 truncate">{{ $io->shipping_address }}{{ $io->city ? ', ' . $io->city : '' }}</p>
                            @endif
                            @if ($io->failed_reason)
                                <p class="text-xs text-red-500 font-medium mt-1.5">⚠️ {{ $io->failed_reason }}</p>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            @if ($io->total)
                                <p class="text-sm font-bold text-primary-600">৳{{ number_format($io->total, 2) }}</p>
                            @endif
                            <p class="text-[11px] text-gray-400 mt-1">{{ $io->last_activity_at?->diffForHumans() }}</p>
                        </div>
                    </div>

                    <div class="flex gap-2 mt-3">
                        @if ($io->phone)
                            <a href="tel:{{ $io->phone }}" class="flex-1 text-center text-green-600 text-xs font-bold bg-green-50 hover:bg-green-100 px-3 py-2 rounded-xl transition">
                                📞 Call
                            </a>
                        @endif
                        <button wire:click="markIncompleteAbandoned({{ $io->id }})"
                            class="flex-1 text-gray-500 text-xs font-bold bg-gray-50 hover:bg-gray-100 px-3 py-2 rounded-xl transition">
                            Mark Abandoned
                        </button>
                        <button wire:click="deleteIncompleteOrder({{ $io->id }})"
                            wire:confirm="Remove this incomplete order record?"
                            class="flex-1 text-red-600 text-xs font-bold bg-red-50 hover:bg-red-100 px-3 py-2 rounded-xl transition">
                            Delete
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500 font-medium text-sm">
                    No incomplete orders right now — nice.
                </div>
            @endforelse
        </div>

        @if ($incompleteOrders->hasPages())
            <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3">
                {{ $incompleteOrders->links() }}
            </div>
        @endif
    @endif

    {{-- ============================================================
         ORDER DETAIL MODAL — bottom sheet on mobile, panel on desktop
    ============================================================ --}}
    @if ($selectedOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-data="{ tab: 'details' }">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" wire:click="closeOrder()"></div>

            <div class="relative bg-white w-full sm:max-w-2xl sm:rounded-3xl rounded-t-3xl shadow-2xl
                        max-h-[92vh] sm:max-h-[85vh] overflow-hidden flex flex-col">

                {{-- Drag handle (mobile) --}}
                <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0">
                    <div class="w-10 h-1.5 rounded-full bg-gray-200"></div>
                </div>

                {{-- Header --}}
                <div class="px-5 pt-2 sm:pt-5 pb-3 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-black text-gray-900 truncate">
                            #{{ $selectedOrder->order_number ?? str_pad($selectedOrder->id, 6, '0', STR_PAD_LEFT) }}
                        </h2>
                        <p class="text-xs text-gray-500 font-medium">{{ $selectedOrder->created_at->format('d M Y · h:i A') }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-lg font-black text-primary-600">৳{{ number_format($selectedOrder->total, 2) }}</span>
                        <button wire:click="closeOrder()" class="text-gray-400 hover:text-gray-900 bg-gray-50 p-2 rounded-full transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Tabs --}}
                <div class="flex gap-1 px-3 pt-3 border-b border-gray-100 shrink-0 overflow-x-auto hide-scrollbar">
                    @php
                        $tabs = [
                            'details' => 'Details',
                            'items'   => 'Items (' . $selectedOrder->items->count() . ')',
                            'fraud'   => 'Fraud',
                            'courier' => 'Courier',
                        ];
                    @endphp
                    @foreach ($tabs as $key => $label)
                        <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'text-primary-600 border-primary-600' : 'text-gray-400 border-transparent hover:text-gray-600'"
                            class="px-3.5 py-2.5 text-xs font-bold border-b-2 whitespace-nowrap transition">
                            {{ $label }}
                            @if ($key === 'fraud' && $selectedOrder->is_flagged)
                                <span class="ml-1">🚩</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Body --}}
                <div class="overflow-y-auto p-5 flex-1">

                    {{-- TAB: Details --}}
                    <div x-show="tab === 'details'" x-cloak class="space-y-5">

                        <form wire:submit="updateOrderDetails" class="space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Name</label>
                                    <input type="text" wire:model="edit_name" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Email</label>
                                    <input type="email" wire:model="edit_email" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Phone</label>
                                    <input type="text" wire:model="edit_phone" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Address</label>
                                    <textarea wire:model="edit_address" rows="2" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">City</label>
                                    <input type="text" wire:model="edit_city" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Postal Code</label>
                                    <input type="text" wire:model="edit_postal" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                </div>
                            </div>
                            <button type="submit" class="w-full py-2.5 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-gray-800 active:scale-[0.99] transition shadow-sm">
                                Save Details
                            </button>
                        </form>

                        @if ($selectedOrder->shippingZone)
                            <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">{{ $selectedOrder->shippingZone->name }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ number_format($selectedOrder->weight_kg, 2) }} kg</p>
                                </div>
                                <span class="text-sm font-extrabold text-gray-900">৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                            </div>
                        @endif

                        @if ($selectedOrder->notes)
                            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-sm text-amber-900">
                                <span class="font-bold block mb-1 text-xs uppercase tracking-wide">Customer Note</span> {{ $selectedOrder->notes }}
                            </div>
                        @endif

                        {{-- Tracking --}}
                        <div class="border-t border-gray-100 pt-5 space-y-3">
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Shipment Tracking</h4>

                            @if ($selectedOrder->tracking_number)
                                <div class="flex items-center gap-3 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-blue-800 uppercase tracking-wide">Active Tracking</p>
                                        <p class="text-sm font-mono font-bold text-blue-900 mt-0.5 truncate">{{ $selectedOrder->tracking_number }}</p>
                                    </div>
                                    @if ($selectedOrder->tracking_url)
                                        <a href="{{ $selectedOrder->tracking_url }}" target="_blank"
                                           class="shrink-0 text-xs font-bold text-blue-600 underline">Track →</a>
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

                        {{-- Status history --}}
                        @if ($selectedOrder->statusHistory->isNotEmpty())
                            <div class="border-t border-gray-100 pt-5">
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Status History</h4>
                                <div class="space-y-3">
                                    @foreach ($selectedOrder->statusHistory->sortByDesc('created_at') as $history)
                                        <div class="flex items-start gap-3 text-sm">
                                            <div class="w-1.5 h-1.5 rounded-full bg-primary-400 mt-1.5 shrink-0"></div>
                                            <div class="min-w-0">
                                                <span class="font-bold text-gray-800 capitalize">{{ $history->status }}</span>
                                                @if($history->note)
                                                    <span class="text-gray-400 text-xs ml-1">— {{ $history->note }}</span>
                                                @endif
                                                <p class="text-xs text-gray-400">{{ $history->created_at->format('d M Y, h:i A') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB: Items --}}
                    <div x-show="tab === 'items'" x-cloak class="space-y-5">
                        <div class="space-y-2.5">
                            @foreach ($selectedOrder->items as $item)
                                <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 border border-gray-100">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 truncate">{{ $item->product_name }}</p>
                                        @if ($item->variant_name)
                                            <p class="text-[11px] font-bold text-primary-600 uppercase tracking-wide mt-0.5">{{ $item->variant_name }}</p>
                                        @endif
                                        <p class="text-xs font-medium text-gray-500 mt-1">Qty {{ $item->quantity }} × ৳{{ number_format($item->unit_price, 2) }}</p>
                                    </div>
                                    <span class="text-sm font-black text-gray-900 shrink-0 ml-3">৳{{ number_format($item->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="bg-gray-900 text-white rounded-2xl p-5">
                            <div class="space-y-2 mb-3">
                                <div class="flex justify-between text-sm text-gray-400 font-medium">
                                    <span>Subtotal</span><span class="text-white">৳{{ number_format($selectedOrder->subtotal, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-400 font-medium">
                                    <span>Shipping</span><span class="text-white">৳{{ number_format($selectedOrder->shipping_cost, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex justify-between items-end border-t border-gray-700 pt-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total</span>
                                <span class="text-2xl font-black text-primary-400">৳{{ number_format($selectedOrder->total, 2) }}</span>
                            </div>
                        </div>
                    </div>

                   {{-- TAB: Fraud --}}
                    <div x-show="tab === 'fraud'" x-cloak class="space-y-4">

                        {{-- Meta Purchase confirmation --}}
                        <div class="rounded-2xl border p-4 {{ $selectedOrder->fb_purchase_sent_at ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200' }}">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold uppercase tracking-wider {{ $selectedOrder->fb_purchase_sent_at ? 'text-green-700' : 'text-amber-700' }}">
                                        Meta Purchase Event
                                    </h4>
                                    @if ($selectedOrder->fb_purchase_sent_at)
                                        <p class="text-xs text-green-700 mt-1">
                                            ✅ Sent {{ $selectedOrder->fb_purchase_sent_at->diffForHumans() }}
                                            @if ($selectedOrder->purchaseConfirmedBy)
                                                by {{ $selectedOrder->purchaseConfirmedBy->name }}
                                            @endif
                                        </p>
                                    @else
                                        <p class="text-xs text-amber-700 mt-1">⚠️ Not sent yet — confirm this is a genuine order first.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex gap-2 mt-3">
                                @if (! $selectedOrder->fb_purchase_sent_at)
                                    <button wire:click="confirmPurchase({{ $selectedOrder->id }})"
                                        wire:confirm="Confirm this is a genuine order and send the Purchase event to Meta?"
                                        class="flex-1 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                                        <span wire:loading.remove wire:target="confirmPurchase({{ $selectedOrder->id }})">✓ Confirm Purchase</span>
                                        <span wire:loading wire:target="confirmPurchase({{ $selectedOrder->id }})">Sending…</span>
                                    </button>
                                @else
                                    <button wire:click="resendPurchase({{ $selectedOrder->id }})"
                                        wire:confirm="Re-send the Purchase event for this order to Meta?"
                                        class="flex-1 py-2.5 bg-white border border-green-300 text-green-700 hover:bg-green-100 text-xs font-bold rounded-xl transition">
                                        <span wire:loading.remove wire:target="resendPurchase({{ $selectedOrder->id }})">↻ Resend Purchase Event</span>
                                        <span wire:loading wire:target="resendPurchase({{ $selectedOrder->id }})">Sending…</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($selectedOrder->is_flagged)
                            <div class="bg-red-50 border border-red-200 rounded-2xl p-4">
                                <div class="flex items-center justify-between mb-2.5">
                                    <h4 class="text-xs font-bold text-red-600 uppercase tracking-wider">🚩 Flagged for Review</h4>
                                    <button wire:click="unflagOrder({{ $selectedOrder->id }})"
                                        class="text-xs font-bold text-red-600 bg-white border border-red-200 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                        Clear
                                    </button>
                                </div>
                                @if (is_array($selectedOrder->flag_reasons) && count($selectedOrder->flag_reasons) > 0)
                                    <ul class="space-y-1">
                                        @foreach ($selectedOrder->flag_reasons as $reason)
                                            <li class="text-xs text-red-700">• {{ $reason }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2">
                            @if ($selectedOrder->fraud_status !== 'fraud')
                                <button wire:click="markAsFraud({{ $selectedOrder->id }})"
                                    wire:confirm="Mark this order as fraud? This will also blacklist the phone number."
                                    class="text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                    🚫 Mark Fraud
                                </button>
                            @else
                                <button wire:click="markAsSafe({{ $selectedOrder->id }})"
                                    class="text-xs font-bold text-green-600 bg-green-50 hover:bg-green-100 px-3 py-1.5 rounded-lg transition">
                                    ✅ Mark Safe
                                </button>
                            @endif
                            <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                class="text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                <span wire:loading.remove wire:target="runFraudCheck({{ $selectedOrder->id }})">Re-check</span>
                                <span wire:loading wire:target="runFraudCheck({{ $selectedOrder->id }})">Checking…</span>
                            </button>
                        </div>

                        @if ($selectedOrder->fraud_status)
                            @php
                                $fs = $selectedOrder->fraud_status;
                                $badgeClass = match($fs) {
                                    'fraud' => 'bg-red-100 text-red-700 border-red-200',
                                    'suspicious' => 'bg-amber-100 text-amber-700 border-amber-200',
                                    'safe' => 'bg-green-100 text-green-700 border-green-200',
                                    default => 'bg-gray-100 text-gray-500 border-gray-200',
                                };
                                $icon = match($fs) { 'fraud' => '🚨', 'suspicious' => '⚠️', 'safe' => '✅', default => '❓' };
                            @endphp
                            <div class="flex items-center justify-between rounded-xl px-4 py-3 border {{ $badgeClass }}">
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

                            @php
                                $rawData = $selectedOrder->fraud_data ?? [];
                                $couriers = ['steadfast','pathao','redx','paperfly','carrybee'];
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
                                                <span class="font-bold text-gray-700 w-10 text-right">{{ number_format($cd['success_ratio'] ?? 0, 0) }}%</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8">
                                <p class="text-xs text-gray-400 mb-3">Not checked yet</p>
                                <button wire:click="runFraudCheck({{ $selectedOrder->id }})"
                                    class="text-xs font-bold bg-gray-900 text-white px-4 py-2.5 rounded-xl hover:bg-gray-800 transition">
                                    Run Fraud Check
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- TAB: Courier --}}
                    <div x-show="tab === 'courier'" x-cloak class="space-y-4">
                        @if ($selectedOrder->courier)
                            <div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3.5">
                                <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Booked via {{ ucfirst($selectedOrder->courier) }}</p>
                                <p class="text-sm font-mono font-bold text-indigo-900">{{ $selectedOrder->consignment_id }}</p>
                                @if ($selectedOrder->courier_status)
                                    <p class="text-xs text-gray-500 mt-1">Status: <span class="font-bold">{{ $selectedOrder->courier_status }}</span></p>
                                @endif
                            </div>

                            <button wire:click="syncCourierStatus({{ $selectedOrder->id }})"
                                class="w-full py-2.5 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition">
                                <span wire:loading.remove wire:target="syncCourierStatus({{ $selectedOrder->id }})">↻ Sync Status</span>
                                <span wire:loading wire:target="syncCourierStatus({{ $selectedOrder->id }})">Syncing…</span>
                            </button>
                        @else
                            <div class="grid grid-cols-4 gap-2">
                                @foreach ([
                                    ['steadfast', '⚡', 'Steadfast'],
                                    ['redx',      '📦', 'RedX'],
                                    ['pathao',    '🛵', 'Pathao'],
                                    ['carrybee',  '🐝', 'Carrybee'],
                                ] as [$val, $icon, $label])
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="selectedCourier" value="{{ $val }}" class="sr-only">
                                        <div class="text-center border-2 rounded-xl py-2.5 px-1 transition
                                            {{ $selectedCourier === $val ? 'border-indigo-500 bg-indigo-50' : 'border-gray-100 hover:border-indigo-200' }}">
                                            <span class="text-lg block">{{ $icon }}</span>
                                            <span class="text-[10px] font-bold {{ $selectedCourier === $val ? 'text-indigo-700' : 'text-gray-500' }}">{{ $label }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            @if ($selectedCourier === 'pathao')
                                <p class="text-[11px] text-amber-600 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                    ⚠️ Pathao requires pre-configured store/city/zone IDs in <code>.env</code>.
                                </p>
                            @endif

                            @if ($selectedCourier === 'carrybee')
                                <div class="space-y-3 bg-gray-50 border border-gray-100 rounded-xl p-3.5">
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Delivery Location</p>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">City</label>
                                            <select wire:model.live="carrybeeCityId"
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                                                <option value="">Select</option>
                                                @foreach ($carrybeeCities as $city)
                                                    <option value="{{ $city['id'] }}">{{ $city['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Zone</label>
                                            <select wire:model.live="carrybeeZoneId" @disabled(empty($carrybeeZones))
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                                <option value="">Select</option>
                                                @foreach ($carrybeeZones as $zone)
                                                    <option value="{{ $zone['id'] }}">{{ $zone['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Area</label>
                                            <select wire:model.live="carrybeeAreaId" @disabled(empty($carrybeeAreas))
                                                class="w-full text-xs rounded-lg border border-gray-200 px-2 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                                <option value="">Optional</option>
                                                @foreach ($carrybeeAreas as $area)
                                                    <option value="{{ $area['id'] }}">{{ $area['name'] }}</option>
                                                @endforeach
                                            </select>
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
                            @endif

                            <button wire:click="bookShipment({{ $selectedOrder->id }})"
                                class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm disabled:opacity-50">
                                <span wire:loading.remove wire:target="bookShipment({{ $selectedOrder->id }})">
                                    Book with {{ ucfirst($selectedCourier) }}
                                </span>
                                <span wire:loading wire:target="bookShipment({{ $selectedOrder->id }})">Booking…</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

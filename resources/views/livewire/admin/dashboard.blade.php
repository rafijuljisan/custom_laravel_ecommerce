<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Dashboard Overview</h1>
            <p class="text-sm text-gray-500 mt-1">Welcome back! Here is what's happening with your store today.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products.create') }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">Add Product</a>
            <a href="{{ route('admin.orders') }}" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">View Orders</a>
        </div>
    </div>

    {{-- Stats Grid (6 Cards) --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        @php
            $cards = [
                ['label' => 'Sales Today',    'value' => '৳' . number_format($totalSalesToday, 2), 'color' => 'bg-green-500',   'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Sales Month',    'value' => '৳' . number_format($totalSalesMonth, 2), 'color' => 'bg-primary-600', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['label' => 'Pending Orders', 'value' => $pendingOrders,                           'color' => 'bg-amber-500',   'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Customers',      'value' => $totalCustomers,                          'color' => 'bg-blue-500',    'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['label' => 'Active Products','value' => $activeProducts,                          'color' => 'bg-purple-500',  'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                ['label' => 'Low Stock Alert','value' => $lowStockCount,                           'color' => 'bg-red-500',     'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex flex-col justify-center">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 {{ $card['color'] }} rounded-lg flex items-center justify-center shadow-inner">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/></svg>
                    </div>
                    <p class="text-[11px] text-gray-500 font-bold uppercase tracking-wider">{{ $card['label'] }}</p>
                </div>
                <p class="text-2xl font-black text-gray-900">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Left Column: Recent Orders (Takes up 2 cols on extra large screens) --}}
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden flex flex-col h-full">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <h2 class="text-base font-bold text-gray-900">Recent Orders</h2>
                    <a href="{{ route('admin.orders') }}" class="text-xs font-bold text-primary-600 hover:text-primary-800 transition bg-primary-50 px-3 py-1.5 rounded-lg">View All</a>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="min-w-full divide-y divide-gray-50">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Order</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse ($recentOrders as $order)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.orders') }}" class="text-sm font-black text-gray-900 hover:text-primary-600 transition">#{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</a>
                                        <p class="text-[11px] font-medium text-gray-400 mt-0.5">{{ $order->items->count() }} item(s)</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                        <p class="text-[11px] font-medium text-gray-500">{{ $order->customer_email }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-sm font-black text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                            @if($order->status === 'pending')        bg-amber-100 text-amber-800
                                            @elseif($order->status === 'processing') bg-primary-100 text-primary-800
                                            @elseif($order->status === 'shipped')    bg-purple-100 text-purple-800
                                            @elseif($order->status === 'delivered')  bg-green-100 text-green-800
                                            @elseif($order->status === 'cancelled')  bg-red-100 text-red-800
                                            @endif">
                                            {{ $order->status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs font-medium text-gray-500">
                                        {{ $order->created_at->diffForHumans() }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm font-medium text-gray-400">No recent orders.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column: Reports & Users --}}
        <div class="xl:col-span-1 space-y-6">

            {{-- Order Status Report --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                <h2 class="text-base font-bold text-gray-900 mb-5">Order Status Report</h2>

                <div class="space-y-4">
                    @php
                        $statuses = [
                            ['label' => 'Pending', 'count' => $orderReport['pending'], 'color' => 'bg-amber-500'],
                            ['label' => 'Processing', 'count' => $orderReport['processing'], 'color' => 'bg-primary-500'],
                            ['label' => 'Shipped', 'count' => $orderReport['shipped'], 'color' => 'bg-purple-500'],
                            ['label' => 'Delivered', 'count' => $orderReport['delivered'], 'color' => 'bg-green-500'],
                            ['label' => 'Cancelled', 'count' => $orderReport['cancelled'], 'color' => 'bg-red-500'],
                        ];
                    @endphp

                    @foreach($statuses as $status)
                        @php $percentage = $orderReport['total'] > 0 ? ($status['count'] / $orderReport['total']) * 100 : 0; @endphp
                        <div>
                            <div class="flex justify-between text-xs font-bold text-gray-700 mb-1.5">
                                <span>{{ $status['label'] }} ({{ $status['count'] }})</span>
                                <span>{{ number_format($percentage, 0) }}%</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="{{ $status['color'] }} h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Newest Customers Feed --}}
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-bold text-gray-900">New Customers</h2>
                    <a href="{{ route('admin.customers') }}" class="text-[11px] font-bold text-gray-400 hover:text-primary-600 transition uppercase tracking-wider">All</a>
                </div>

                <div class="space-y-4">
                    @forelse ($recentCustomers as $customer)
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-primary-50 border border-primary-100 flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-black text-primary-600">{{ strtoupper(substr($customer->name, 0, 1)) }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $customer->name }}</p>
                                <p class="text-xs text-gray-400 truncate">{{ $customer->email }}</p>
                            </div>
                            <span class="text-[10px] font-bold text-gray-400">{{ $customer->created_at->diffForHumans(null, true, true) }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-xs font-medium text-gray-400">No recent signups.</div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

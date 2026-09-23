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

@php
    // Safety fallbacks only — the controller now supplies all of these.
        $totalSalesYesterday = $totalSalesYesterday ?? 0;
        $totalSalesAllTime   = $totalSalesAllTime ?? 0;
        $todayByMethod       = $todayByMethod     ?? [];
        $yesterdayByMethod   = $yesterdayByMethod ?? [];
        $totalOrdersCount    = $totalOrdersCount  ?? ($orderReport['total'] ?? 0);
        $ordersProcessing    = $ordersProcessing  ?? ($orderReport['processing'] ?? 0);
        $ordersDelivered     = $ordersDelivered   ?? ($orderReport['delivered'] ?? 0);
        $pendingOrdersValue  = $pendingOrdersValue ?? null;

        $weeklySalesLabels = $weeklySalesLabels ?? [];
        $weeklySalesData   = $weeklySalesData   ?? [];
        $weeklyOrdersData  = $weeklyOrdersData  ?? [];
        $bestSellingLabels = $bestSellingLabels ?? [];
        $bestSellingData   = $bestSellingData   ?? [];
    @endphp

    {{-- Top Summary Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

        {{-- Today Orders --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-100 border border-white/60">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">Today Orders</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesToday, 2) }}</p>
            <div class="flex flex-wrap items-center gap-3 mt-3 pt-3 border-t border-white/70 text-[11px] text-gray-600">
                @forelse($todayByMethod as $method => $amount)
                    <span>{{ ucfirst($method ?: 'Other') }} <b class="text-gray-800">৳{{ number_format($amount, 2) }}</b></span>
                @empty
                    <span class="text-gray-400">No paid orders yet today</span>
                @endforelse
            </div>
        </div>

        {{-- Yesterday Orders --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100 border border-white/60">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">Yesterday Orders</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesYesterday, 2) }}</p>
            <div class="flex flex-wrap items-center gap-3 mt-3 pt-3 border-t border-white/70 text-[11px] text-gray-600">
                @forelse($yesterdayByMethod as $method => $amount)
                    <span>{{ ucfirst($method ?: 'Other') }} <b class="text-gray-800">৳{{ number_format($amount, 2) }}</b></span>
                @empty
                    <span class="text-gray-400">No paid orders yesterday</span>
                @endforelse
            </div>
        </div>

        {{-- This Month --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-fuchsia-50 via-purple-50 to-pink-100 border border-white/60 flex flex-col justify-center">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">This Month</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesMonth, 2) }}</p>
        </div>

        {{-- Last Month --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-teal-50 via-emerald-50 to-lime-100 border border-white/60 flex flex-col justify-center">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">Last Month</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesLastMonth ?? 0, 2) }}</p>
        </div>

        {{-- All-Time Sales --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-rose-50 via-pink-50 to-fuchsia-100 border border-white/60 flex flex-col justify-center">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-pink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">All-Time Sales</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesAllTime ?? 0, 2) }}</p>
        </div>
    </div>

    {{-- Order Counters Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $counters = [
                ['label' => 'Total Order',       'value' => $totalOrdersCount,          'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'bg' => 'bg-primary-50', 'fg' => 'text-primary-600'],
                ['label' => 'Orders Pending',    'value' => $pendingOrders,             'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'bg' => 'bg-amber-50', 'fg' => 'text-amber-600'],
                ['label' => 'Orders Processing', 'value' => $ordersProcessing,          'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15', 'bg' => 'bg-blue-50', 'fg' => 'text-blue-600'],
                ['label' => 'Orders Delivered',  'value' => $ordersDelivered,           'icon' => 'M5 13l4 4L19 7', 'bg' => 'bg-emerald-50', 'fg' => 'text-emerald-600'],
            ];
        @endphp
        @foreach ($counters as $c)
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl {{ $c['bg'] }} flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 {{ $c['fg'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $c['icon'] }}"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-semibold">{{ $c['label'] }}</p>
                    <p class="text-xl font-black text-gray-900">{{ number_format($c['value']) }}</p>
                    @if($c['label'] === 'Orders Pending' && !is_null($pendingOrdersValue))
                        <p class="text-[11px] text-amber-600 font-bold mt-0.5">৳{{ number_format($pendingOrdersValue, 2) }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Weekly Sales --}}
        <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-gray-900">Weekly Sales</h2>
                <div class="flex items-center gap-1 bg-gray-50 rounded-lg p-1">
                    <button type="button" id="weeklyViewSales" onclick="window.setWeeklyChartView('sales')"
                            class="px-3 py-1.5 text-xs font-bold rounded-md bg-white text-primary-700 shadow-sm transition">Sales</button>
                    <button type="button" id="weeklyViewOrders" onclick="window.setWeeklyChartView('orders')"
                            class="px-3 py-1.5 text-xs font-bold rounded-md text-gray-400 transition">Orders</button>
                </div>
            </div>
            <div class="h-72">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>

        {{-- Best Selling Products --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 flex flex-col">
            <h2 class="text-base font-bold text-gray-900 mb-4">Best Selling Products</h2>
            <div class="flex-1 flex items-center justify-center">
                <canvas id="bestSellingChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Left: Order Status Report | Right: New Customers --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">Order Status Report</h2>
            <div class="space-y-4">
                @php
                    $statuses = [
                        ['label' => 'Pending', 'count' => $orderReport['pending'] ?? 0, 'color' => 'bg-amber-500'],
                        ['label' => 'Processing', 'count' => $orderReport['processing'] ?? 0, 'color' => 'bg-primary-500'],
                        ['label' => 'Shipped', 'count' => $orderReport['shipped'] ?? 0, 'color' => 'bg-purple-500'],
                        ['label' => 'Delivered', 'count' => $orderReport['delivered'] ?? 0, 'color' => 'bg-emerald-500'],
                        ['label' => 'Returned', 'count' => $orderReport['returned'] ?? 0, 'color' => 'bg-orange-500'],
                        ['label' => 'Cancelled', 'count' => $orderReport['cancelled'] ?? 0, 'color' => 'bg-red-500'],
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

    {{-- Recent Orders Table --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-gray-900">Recent Order</h2>
            <a href="{{ route('admin.orders') }}" class="text-xs font-bold text-primary-600 hover:text-primary-800 transition bg-primary-50 px-3 py-1.5 rounded-lg">View All</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-50">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Invoice No</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Order Time</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Customer Name</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($recentOrders as $order)
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.orders') }}" class="text-sm font-black text-gray-900 hover:text-primary-600 transition">#{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</a>
                                <p class="text-[11px] font-medium text-gray-400 mt-0.5">{{ $order->items->count() }} item(s)</p>
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-gray-500">
                                {{ $order->created_at->format('M j, Y g:i A') }}
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                                <p class="text-[11px] font-medium text-gray-500">{{ $order->customer_email }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold text-gray-700">
                                {{ ucfirst($order->payment_method ?? '—') }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm font-black text-primary-600">৳{{ number_format($order->total, 2) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    @if($order->status === 'pending')        bg-amber-100 text-amber-700
                                    @elseif($order->status === 'processing') bg-primary-100 text-primary-700
                                    @elseif($order->status === 'shipped')    bg-purple-100 text-purple-700
                                    @elseif($order->status === 'delivered')  bg-emerald-100 text-emerald-700
                                    @elseif($order->status === 'cancelled')  bg-red-100 text-red-700
                                    @endif">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.orders') }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-gray-400">No recent orders.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const rootStyles = getComputedStyle(document.documentElement);
        const primary = rootStyles.getPropertyValue('--color-primary-600').trim() || '#4F46E5';
        const primaryFaint = rootStyles.getPropertyValue('--color-primary-100').trim() || '#E0E7FF';

        // --- Weekly Sales / Orders (Line Chart, toggleable) ---
        const weeklyLabels = @json($weeklySalesLabels);
        const weeklySales = @json($weeklySalesData);
        const weeklyOrders = @json($weeklyOrdersData);

        const salesCtx = document.getElementById('weeklySalesChart');
        let weeklyChart = null;

        if (salesCtx) {
            weeklyChart = new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: weeklyLabels.length ? weeklyLabels : ['—'],
                    datasets: [{
                        label: 'Sales (৳)',
                        data: weeklySales.length ? weeklySales : [0],
                        borderColor: primary,
                        backgroundColor: primaryFaint,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointBackgroundColor: primary,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        borderWidth: 2.5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, usePointStyle: true, font: { size: 11, weight: 'bold' } } },
                        tooltip: {
                            backgroundColor: '#111827',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    return weeklyChart.currentView === 'orders'
                                        ? ctx.parsed.y + ' order(s)'
                                        : '৳' + ctx.parsed.y.toLocaleString();
                                }
                            }
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#9CA3AF', font: { size: 11 } } },
                        y: { grid: { color: '#F3F4F6' }, ticks: { color: '#9CA3AF', font: { size: 11 } }, beginAtZero: true },
                    }
                }
            });
            weeklyChart.currentView = 'sales';
        }

        window.setWeeklyChartView = function (view) {
            if (!weeklyChart) return;

            const salesBtn = document.getElementById('weeklyViewSales');
            const ordersBtn = document.getElementById('weeklyViewOrders');
            const activeCls = ['bg-white', 'text-primary-700', 'shadow-sm'];
            const inactiveCls = ['text-gray-400'];

            weeklyChart.currentView = view;

            if (view === 'orders') {
                weeklyChart.data.datasets[0].label = 'Orders';
                weeklyChart.data.datasets[0].data = weeklyOrders.length ? weeklyOrders : [0];
                ordersBtn.classList.add(...activeCls);
                ordersBtn.classList.remove(...inactiveCls);
                salesBtn.classList.remove(...activeCls);
                salesBtn.classList.add(...inactiveCls);
            } else {
                weeklyChart.data.datasets[0].label = 'Sales (৳)';
                weeklyChart.data.datasets[0].data = weeklySales.length ? weeklySales : [0];
                salesBtn.classList.add(...activeCls);
                salesBtn.classList.remove(...inactiveCls);
                ordersBtn.classList.remove(...activeCls);
                ordersBtn.classList.add(...inactiveCls);
            }

            weeklyChart.update();
        };

        // --- Best Selling Products (Pie Chart) ---
        const bestLabels = @json($bestSellingLabels);
        const bestData = @json($bestSellingData);
        const pieColors = [primary, '#10B981', '#F59E0B', '#38BDF8', '#F43F5E', '#A78BFA'];

        const pieCtx = document.getElementById('bestSellingChart');
        if (pieCtx) {
            new Chart(pieCtx, {
                type: 'pie',
                data: {
                    labels: bestLabels.length ? bestLabels : ['No data yet'],
                    datasets: [{
                        data: bestData.length ? bestData : [1],
                        backgroundColor: bestData.length ? pieColors : ['#F3F4F6'],
                        borderColor: '#fff',
                        borderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, font: { size: 11, weight: 'bold' }, padding: 14 } },
                        tooltip: { backgroundColor: '#111827', padding: 10, cornerRadius: 8 },
                    }
                }
            });
        }
    });
    </script>
</div>

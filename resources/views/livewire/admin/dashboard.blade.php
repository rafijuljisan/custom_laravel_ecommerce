<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Dashboard Overview</h1>
            <p class="text-sm text-gray-500 mt-1">Welcome back! Here is what's happening with your store today.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('products.create')
                <a href="{{ route('admin.products.create') }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">Add Product</a>
            @endcan
            @can('orders.view')
                <a href="{{ route('admin.orders') }}" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition shadow-sm">View Orders</a>
            @endcan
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

    {{-- Quick Access Shortcuts --}}
    @php
        // [label, route name, permission, icon path, tile color]
        $shortcuts = [
            ['Orders',         'admin.orders',                'orders.view',           'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', 'primary'],
            ['Products',       'admin.products',              'products.view',         'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'blue'],
            ['Add Product',    'admin.products.create',       'products.create',       'M12 4v16m8-8H4', 'emerald'],
            ['Categories',     'admin.categories',            'categories.view',       'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z', 'amber'],
            ['Customers',      'admin.customers',             'customers.view',        'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'sky'],
            ['Coupons',        'admin.coupons',               'coupons.view',          'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z', 'pink'],
            ['Banners',        'admin.banners',               'banners.view',          'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'purple'],
            ['Shipping Zones', 'admin.shipping-zones',        'shipping-zone.view',    'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10m10 0H3m10 0h2m4 0h1v-5l-3-4h-3v9m-7 3a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4z', 'teal'],
            ['Reviews',        'admin.reviews',               'product-reviews.view',  'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z', 'amber'],
            ['Analytics',      'admin.analytics',             'dashboard.view',        'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'indigo'],
            ['Meta Events',    'admin.fb-capi-events',        'dashboard.view',        'M13 10V3L4 14h7v7l9-11h-7z', 'blue'],
            ['Fraud Lists',    'admin.fraud-lists',           'settings.view',         'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'red'],
            ['Finance',        'admin.finance.home',          'finance_dashboard.view','M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', 'emerald'],
            ['Staff',          'admin.staff',                 'settings.view',         'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'slate'],
            ['Roles',          'admin.roles',                 'roles.view',            'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z', 'slate'],
            ['Activity Log',   'admin.activity-log',          'settings.view',         'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 'slate'],
            ['Settings',       'admin.settings',              'settings.view',         'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4', 'slate'],
        ];

        // Full class names so Tailwind always generates them.
        $shortcutColors = [
            'primary' => 'bg-primary-50 text-primary-600',
            'blue'    => 'bg-blue-50 text-blue-600',
            'emerald' => 'bg-emerald-50 text-emerald-600',
            'amber'   => 'bg-amber-50 text-amber-600',
            'sky'     => 'bg-sky-50 text-sky-600',
            'pink'    => 'bg-pink-50 text-pink-600',
            'purple'  => 'bg-purple-50 text-purple-600',
            'teal'    => 'bg-teal-50 text-teal-600',
            'indigo'  => 'bg-indigo-50 text-indigo-600',
            'red'     => 'bg-red-50 text-red-600',
            'slate'   => 'bg-slate-100 text-slate-600',
        ];
    @endphp

    <div>
        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Quick Access</h2>
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-9 gap-3">
            @foreach ($shortcuts as [$label, $routeName, $permission, $iconPath, $color])
                @can($permission)
                    <a href="{{ route($routeName) }}" wire:navigate
                       class="group bg-white rounded-2xl border border-gray-100 shadow-sm p-3 flex flex-col items-center justify-center gap-2 text-center transition hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-md">
                        <span class="w-10 h-10 rounded-xl flex items-center justify-center {{ $shortcutColors[$color] ?? $shortcutColors['slate'] }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/></svg>
                        </span>
                        <span class="text-[11px] font-bold text-gray-700 group-hover:text-primary-700 leading-tight">{{ $label }}</span>
                    </a>
                @endcan
            @endforeach
        </div>
    </div>

    @unless ($canSales || $canOrders || $canProducts || $canCustomers || $canVisitors)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-8 text-center text-sm font-medium text-gray-400">
            You don't have access to any dashboard statistics yet. Use the shortcuts above to navigate.
        </div>
    @endunless

    {{-- Top Summary Row --}}
    @if ($canSales)
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

        {{-- Today Orders --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-100 border border-white/60">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">Today's Sales</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesToday, 2) }}</p>
            <div class="flex flex-wrap items-center gap-3 mt-3 pt-3 border-t border-white/70 text-[11px] text-gray-600">
                @forelse($todayByMethod as $method => $amount)
                    <span>{{ ucfirst($method ?: 'Other') }} <b class="text-gray-800">৳{{ number_format($amount, 2) }}</b></span>
                @empty
                    <span class="text-gray-400">No orders yet today</span>
                @endforelse
            </div>
        </div>

        {{-- Yesterday Orders --}}
        <div class="rounded-2xl p-5 shadow-sm bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100 border border-white/60">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/80 shadow-sm flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-xs text-gray-600 font-semibold">Yesterday's Sales</p>
            </div>
            <p class="text-2xl font-black text-gray-900">৳{{ number_format($totalSalesYesterday, 2) }}</p>
            <div class="flex flex-wrap items-center gap-3 mt-3 pt-3 border-t border-white/70 text-[11px] text-gray-600">
                @forelse($yesterdayByMethod as $method => $amount)
                    <span>{{ ucfirst($method ?: 'Other') }} <b class="text-gray-800">৳{{ number_format($amount, 2) }}</b></span>
                @empty
                    <span class="text-gray-400">No orders yesterday</span>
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

    @endif

    {{-- Order Counters Row --}}
    @if ($canOrders)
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

    @endif

    {{-- Website visitors (live / daily / weekly / monthly / total) --}}
    @if ($canVisitors)
        @livewire('admin.visitor-stats')
    @endif

    {{-- Charts Row --}}
    @if ($canSales || $canOrders || $canProducts)
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Weekly Sales --}}
        @if ($canSales || $canOrders)
        <div class="{{ $canProducts ? 'xl:col-span-2' : 'xl:col-span-3' }} bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-gray-900">{{ $canSales ? 'Weekly Sales' : 'Weekly Orders' }}</h2>
                @if ($canSales && $canOrders)
                    <div class="flex items-center gap-1 bg-gray-50 rounded-lg p-1">
                        <button type="button" id="weeklyViewSales" onclick="window.setWeeklyChartView('sales')"
                                class="px-3 py-1.5 text-xs font-bold rounded-md bg-white text-primary-700 shadow-sm transition">Sales</button>
                        <button type="button" id="weeklyViewOrders" onclick="window.setWeeklyChartView('orders')"
                                class="px-3 py-1.5 text-xs font-bold rounded-md text-gray-400 transition">Orders</button>
                    </div>
                @endif
            </div>
            <div class="h-72">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>

        @endif

        {{-- Best Selling Products --}}
        @if ($canProducts)
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 flex flex-col">
            <h2 class="text-base font-bold text-gray-900 mb-4">Best Selling Products</h2>
            <div class="flex-1 flex items-center justify-center">
                <canvas id="bestSellingChart"></canvas>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- Left: Order Status Report | Right: New Customers --}}
    @if ($canOrders || $canCustomers)
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        @if ($canOrders)
        <div class="{{ $canCustomers ? 'xl:col-span-2' : 'xl:col-span-3' }} bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">Order Status Report</h2>
            <div class="space-y-4">
                @php
                    // Full class names so Tailwind always generates them.
                    $barColors = [
                        'amber'  => 'bg-amber-500',
                        'sky'    => 'bg-sky-500',
                        'slate'  => 'bg-slate-500',
                        'blue'   => 'bg-blue-500',
                        'indigo' => 'bg-indigo-500',
                        'purple' => 'bg-purple-500',
                        'green'  => 'bg-emerald-500',
                        'orange' => 'bg-orange-500',
                        'rose'   => 'bg-rose-500',
                        'red'    => 'bg-red-500',
                    ];

                    $statuses = collect(\App\Models\Order::STATUS_META)
                        ->map(fn ($meta, $key) => [
                            'label' => $meta['label'],
                            'count' => $statusCounts[$key] ?? 0,
                            'color' => $barColors[$meta['color']] ?? 'bg-gray-500',
                        ])
                        ->values()
                        ->all();
                @endphp
                @foreach($statuses as $status)
                    @php $percentage = $totalOrdersCount > 0 ? ($status['count'] / $totalOrdersCount) * 100 : 0; @endphp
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

        @endif

        @if ($canCustomers)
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
        @endif
    </div>
    @endif

    {{-- Recent Orders Table --}}
    @if ($canOrders)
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
                                {{ $order->created_at->timezone('Asia/Dhaka')->format('M j, Y g:i A') }}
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
                                <x-admin.status-pill :status="$order->status" />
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
    @endif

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

        const canSales = @json($canSales);
        const canOrders = @json($canOrders);

        window.setWeeklyChartView = function (view) {
            if (!weeklyChart) return;

            // Never switch to a series the user is not allowed to see.
            if (view === 'orders' && !canOrders) view = 'sales';
            if (view === 'sales' && !canSales) view = 'orders';

            // The toggle only exists when the user can see both series.
            const salesBtn = document.getElementById('weeklyViewSales');
            const ordersBtn = document.getElementById('weeklyViewOrders');
            const activeCls = ['bg-white', 'text-primary-700', 'shadow-sm'];
            const inactiveCls = ['text-gray-400'];

            weeklyChart.currentView = view;

            if (view === 'orders') {
                weeklyChart.data.datasets[0].label = 'Orders';
                weeklyChart.data.datasets[0].data = weeklyOrders.length ? weeklyOrders : [0];
                if (salesBtn && ordersBtn) {
                    ordersBtn.classList.add(...activeCls);
                    ordersBtn.classList.remove(...inactiveCls);
                    salesBtn.classList.remove(...activeCls);
                    salesBtn.classList.add(...inactiveCls);
                }
            } else {
                weeklyChart.data.datasets[0].label = 'Sales (৳)';
                weeklyChart.data.datasets[0].data = weeklySales.length ? weeklySales : [0];
                if (salesBtn && ordersBtn) {
                    salesBtn.classList.add(...activeCls);
                    salesBtn.classList.remove(...inactiveCls);
                    ordersBtn.classList.remove(...activeCls);
                    ordersBtn.classList.add(...inactiveCls);
                }
            }

            weeklyChart.update();
        };

        // Users who can only see orders should start on the orders series.
        if (!canSales && canOrders) {
            window.setWeeklyChartView('orders');
        }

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

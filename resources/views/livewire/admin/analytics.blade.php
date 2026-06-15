<div
    x-data="{
        revenueChart: null,
        customerChart: null,

        initRevenueChart(data) {
            if (this.revenueChart) { this.revenueChart.destroy(); }
            const ctx = document.getElementById('revenueChart');
            if (!ctx || !data.labels.length) return;
            this.revenueChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Revenue (BDT)',
                            data: data.revenue,
                            backgroundColor: 'rgba(99,102,241,0.15)',
                            borderColor: '#6366F1',
                            borderWidth: 2,
                            borderRadius: 6,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Orders',
                            data: data.orders,
                            type: 'line',
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16,185,129,0.08)',
                            borderWidth: 2,
                            pointRadius: 4,
                            pointBackgroundColor: '#10B981',
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y1',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { font: { family: 'Inter', size: 12 }, usePointStyle: true } },
                        tooltip: {
                            callbacks: {
                                label: ctx => ctx.dataset.yAxisID === 'y'
                                    ? ' BDT ' + ctx.parsed.y.toLocaleString('en-BD', { minimumFractionDigits: 2 })
                                    : ' ' + ctx.parsed.y + ' orders'
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 11 } } },
                        y: {
                            position: 'left',
                            grid: { color: 'rgba(0,0,0,0.04)' },
                            ticks: {
                                font: { family: 'Inter', size: 11 },
                                callback: v => 'BDT ' + v.toLocaleString()
                            }
                        },
                        y1: {
                            position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: { font: { family: 'Inter', size: 11 } }
                        }
                    }
                }
            });
        },

        initCustomerChart(data) {
            if (this.customerChart) { this.customerChart.destroy(); }
            const ctx = document.getElementById('customerChart');
            if (!ctx || !data.labels.length) return;
            this.customerChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'New Customers',
                        data: data.counts,
                        borderColor: '#3B82F6',
                        backgroundColor: 'rgba(59,130,246,0.08)',
                        borderWidth: 2,
                        pointRadius: 4,
                        pointBackgroundColor: '#3B82F6',
                        tension: 0.4,
                        fill: true,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 11 } } },
                        y: { grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { stepSize: 1, font: { family: 'Inter', size: 11 } } }
                    }
                }
            });
        }
    }"
    x-init="
        $nextTick(() => {
            $wire.dispatch('requestChartData');
        });
        $wire.on('chartDataReady', ({ revenue, customers }) => {
            initRevenueChart(revenue);
            initCustomerChart(customers);
        });
        $wire.on('chartDataUpdated', ({ revenue, customers }) => {
            initRevenueChart(revenue);
            initCustomerChart(customers);
        });
    "
    class="space-y-6"
>

{{-- CDN Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

{{-- ── Page Header ───────────────────────────────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Reports & Analytics</h1>
        <p class="text-sm text-gray-500 mt-1">Track revenue, orders, products and customer growth.</p>
    </div>

    {{-- Period Selector --}}
    <div class="flex items-center gap-2 flex-wrap">
        @foreach(['daily' => 'Today', 'weekly' => 'This Week', 'monthly' => 'This Month', 'yearly' => 'This Year'] as $key => $label)
            <button
                wire:click="$set('period', '{{ $key }}')"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ $period === $key ? 'bg-primary-600 text-white shadow-sm' : 'bg-white border border-gray-200 text-gray-600 hover:border-primary-400 hover:text-primary-600' }}"
            >{{ $label }}</button>
        @endforeach

        {{-- Custom date range --}}
        <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-2 py-1">
            <input type="date" wire:model="dateFrom"
                class="text-xs text-gray-700 border-0 outline-none bg-transparent font-semibold w-32">
            <span class="text-gray-300 text-xs">→</span>
            <input type="date" wire:model="dateTo"
                class="text-xs text-gray-700 border-0 outline-none bg-transparent font-semibold w-32">
            <button wire:click="applyCustomRange"
                class="ml-1 px-2 py-0.5 bg-primary-600 text-white text-[10px] font-bold rounded-lg hover:bg-primary-700 transition">
                Go
            </button>
        </div>

        {{-- Export Buttons --}}
        <div class="flex items-center gap-2 ml-2 border-l border-gray-200 pl-2">
            <button
                wire:click="exportPdf"
                wire:loading.attr="disabled"
                class="flex items-center gap-1.5 px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition shadow-sm"
                title="Export PDF report"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                PDF
            </button>
            <button
                wire:click="exportExcel"
                wire:loading.attr="disabled"
                class="flex items-center gap-1.5 px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-xl transition shadow-sm"
                title="Export orders CSV"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export CSV
            </button>
            <button
                wire:click="exportProductsCsv"
                wire:loading.attr="disabled"
                class="flex items-center gap-1.5 px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl transition shadow-sm"
                title="Export products CSV"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Products CSV
            </button>
        </div>
    </div>
</div>

{{-- ── KPI Cards ─────────────────────────────────────────────────────────── --}}
@php
    $kpis = [
        'revenue'       => ['label' => 'Total Revenue',    'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'bg-green-500'],
        'orders'        => ['label' => 'Total Orders',     'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'color' => 'bg-primary-600'],
        'avg_order'     => ['label' => 'Avg. Order Value', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'color' => 'bg-amber-500'],
        'new_customers' => ['label' => 'New Customers',    'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z', 'color' => 'bg-blue-500'],
    ];
@endphp

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach ($kpis as $key => $meta)
        @php
            $kpi  = $this->summaryKpis[$key];
            $curr = $kpi['value'];
            $prev = $kpi['prev'];
            $change = $prev > 0 ? (($curr - $prev) / $prev) * 100 : ($curr > 0 ? 100 : 0);
            $up   = $change >= 0;
            $fmt  = $kpi['format'] === 'currency' ? '৳' . number_format($curr, 2) : number_format($curr);
        @endphp
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 {{ $meta['color'] }} rounded-xl flex items-center justify-center shadow-inner">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $meta['icon'] }}"/>
                    </svg>
                </div>
                <span class="flex items-center gap-1 text-xs font-bold px-2 py-0.5 rounded-full
                    {{ $up ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' }}">
                    @if($up)
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                    @else
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    @endif
                    {{ number_format(abs($change), 1) }}%
                </span>
            </div>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ $meta['label'] }}</p>
            <p class="text-2xl font-black text-gray-900 mt-1">{{ $fmt }}</p>
            <p class="text-xs text-gray-400 mt-1">vs prev period</p>
        </div>
    @endforeach
</div>

{{-- ── Tabs ──────────────────────────────────────────────────────────────── --}}
<div class="flex gap-1 bg-gray-100 p-1 rounded-2xl w-fit">
    @foreach(['sales' => 'Sales', 'products' => 'Products', 'customers' => 'Customers', 'coupons' => 'Coupons'] as $t => $label)
        <button
            wire:click="$set('tab', '{{ $t }}')"
            class="px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $tab === $t ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}"
        >{{ $label }}</button>
    @endforeach
</div>

{{-- ══════════════════ TAB: SALES ══════════════════ --}}
@if($tab === 'sales')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- Revenue Chart (2/3 width) --}}
    <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-base font-bold text-gray-900">Revenue & Orders</h2>
                <p class="text-xs text-gray-400 mt-0.5">Bars = revenue · Line = order count</p>
            </div>
            <div wire:loading wire:target="period" class="text-xs text-gray-400 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Updating...
            </div>
        </div>
        <div class="h-72">
            @if(count($this->revenueChartData['labels']))
                <canvas id="revenueChart"></canvas>
            @else
                <div class="h-full flex items-center justify-center text-sm text-gray-400">No data for this period.</div>
            @endif
        </div>
    </div>

    {{-- Order Status Donut --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-bold text-gray-900 mb-5">Order Status</h2>
        @php
            $statusColors = [
                'pending'    => ['bg' => 'bg-amber-400',  'text' => 'text-amber-700',  'bar' => 'bg-amber-400'],
                'processing' => ['bg' => 'bg-primary-500','text' => 'text-primary-700','bar' => 'bg-primary-500'],
                'shipped'    => ['bg' => 'bg-purple-500', 'text' => 'text-purple-700', 'bar' => 'bg-purple-500'],
                'delivered'  => ['bg' => 'bg-green-500',  'text' => 'text-green-700',  'bar' => 'bg-green-500'],
                'cancelled'  => ['bg' => 'bg-red-500',    'text' => 'text-red-700',    'bar' => 'bg-red-500'],
            ];
            $breakdown = $this->orderStatusBreakdown;
        @endphp
        <div class="space-y-4">
            @foreach($statusColors as $status => $colors)
                @php
                    $info = $breakdown[$status] ?? ['count' => 0, 'percentage' => 0];
                @endphp
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <div class="flex items-center gap-2">
                            <div class="w-2 h-2 rounded-full {{ $colors['bg'] }}"></div>
                            <span class="text-xs font-semibold text-gray-700 capitalize">{{ $status }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-gray-900">{{ $info['count'] }}</span>
                            <span class="text-xs text-gray-400 w-8 text-right">{{ $info['percentage'] }}%</span>
                        </div>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5">
                        <div class="{{ $colors['bar'] }} h-1.5 rounded-full transition-all duration-500" style="width: {{ $info['percentage'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5 pt-4 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs font-semibold text-gray-500">Total Orders</span>
            <span class="text-lg font-black text-gray-900">{{ $breakdown['total'] ?? 0 }}</span>
        </div>

        {{-- Payment Methods --}}
        <h3 class="text-sm font-bold text-gray-900 mt-5 mb-3">Payment Methods</h3>
        <div class="space-y-2">
            @forelse($this->paymentMethodBreakdown as $pm)
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-gray-700 capitalize">{{ $pm->payment_method ?? 'Unknown' }}</span>
                    <div class="flex items-center gap-3">
                        <span class="text-gray-500">{{ $pm->count }} orders</span>
                        <span class="font-bold text-gray-900">৳{{ number_format($pm->revenue, 0) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-400">No data.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Top Cities --}}
<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
    <h2 class="text-base font-bold text-gray-900 mb-5">Orders by City</h2>
    @php $cities = $this->topCities; $maxOrders = $cities->max('order_count') ?: 1; @endphp
    @if($cities->isEmpty())
        <p class="text-sm text-gray-400">No data for this period.</p>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($cities as $i => $city)
                <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-gray-400 w-4">{{ $i + 1 }}</span>
                    <div class="flex-1">
                        <div class="flex justify-between mb-1">
                            <span class="text-sm font-semibold text-gray-800">{{ $city->city }}</span>
                            <span class="text-xs font-bold text-primary-600">{{ $city->order_count }} orders</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-1.5">
                            <div class="bg-primary-400 h-1.5 rounded-full" style="width: {{ ($city->order_count / $maxOrders) * 100 }}%"></div>
                        </div>
                        <p class="text-xs text-gray-400 mt-0.5">৳{{ number_format($city->revenue, 0) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endif

{{-- ══════════════════ TAB: PRODUCTS ══════════════════ --}}
@if($tab === 'products')
<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
        <h2 class="text-base font-bold text-gray-900">Best Selling Products</h2>
        <span class="text-xs text-gray-400">by units sold · {{ ucfirst($period) }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-white">
                <tr>
                    <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">#</th>
                    <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Units Sold</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Orders</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Revenue</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Stock</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($this->bestSellingProducts as $i => $item)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-sm font-black text-gray-400">{{ $i + 1 }}</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if($item->product?->primary_image_url)
                                    <img src="{{ $item->product->primary_image_url }}" alt="{{ $item->product_name }}" class="w-10 h-10 rounded-xl object-cover border border-gray-100 flex-shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-4 h-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    </div>
                                @endif
                                <div>
                                    <p class="text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                    @if($item->product)
                                        <p class="text-xs text-gray-400">{{ $item->product->category?->name }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="text-sm font-black text-gray-900">{{ number_format($item->total_qty) }}</span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-semibold text-gray-600">
                            {{ number_format($item->order_count) }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="text-sm font-black text-primary-600">৳{{ number_format($item->total_revenue, 2) }}</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if($item->product)
                                @if($item->product->isOutOfStock())
                                    <span class="px-2 py-0.5 bg-red-100 text-red-700 text-[10px] font-bold rounded-full">Out of stock</span>
                                @elseif($item->product->isLowStock())
                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-bold rounded-full">Low ({{ $item->product->stock_quantity }})</span>
                                @else
                                    <span class="text-sm font-semibold text-gray-600">{{ number_format($item->product->stock_quantity) }}</span>
                                @endif
                            @else
                                <span class="text-xs text-gray-300">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center text-sm text-gray-400">No sales data for this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ══════════════════ TAB: CUSTOMERS ══════════════════ --}}
@if($tab === 'customers')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- Customer Acquisition Chart --}}
    <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-bold text-gray-900 mb-1">Customer Acquisition</h2>
        <p class="text-xs text-gray-400 mb-6">New signups over selected period</p>
        <div class="h-72">
            @if(count($this->customerAcquisitionData['labels']))
                <canvas id="customerChart"></canvas>
            @else
                <div class="h-full flex items-center justify-center text-sm text-gray-400">No sign-ups in this period.</div>
            @endif
        </div>
    </div>

    {{-- Customer KPIs --}}
    <div class="space-y-4">
        @php
            [$from, $to] = [$this->summaryKpis['new_customers']['value'], null];
            $totalCustomers = \App\Models\User::where('is_admin', false)->count();
            $withOrders     = \App\Models\User::where('is_admin', false)->whereHas('orders')->count();
            $repeatRate     = $totalCustomers > 0 ? round(($withOrders / $totalCustomers) * 100, 1) : 0;
        @endphp
        @foreach([
            ['label' => 'Total Customers',  'value' => number_format($totalCustomers), 'icon' => 'bg-blue-500',    'svg' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['label' => 'Customers w/ Orders', 'value' => number_format($withOrders), 'icon' => 'bg-green-500', 'svg' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
            ['label' => 'Ordered At Least Once', 'value' => $repeatRate . '%', 'icon' => 'bg-purple-500', 'svg' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
        ] as $stat)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
                <div class="w-10 h-10 {{ $stat['icon'] }} rounded-xl flex items-center justify-center shadow-inner flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $stat['svg'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400">{{ $stat['label'] }}</p>
                    <p class="text-xl font-black text-gray-900">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- ══════════════════ TAB: COUPONS ══════════════════ --}}
@if($tab === 'coupons')
<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-gray-900">Coupon Overview</h2>
            <p class="text-xs text-gray-400 mt-0.5">
                To track per-order coupon usage, add a <code class="bg-gray-100 px-1 rounded text-primary-600">coupon_code</code> column to the <code class="bg-gray-100 px-1 rounded text-primary-600">orders</code> table.
            </p>
        </div>
        <a href="{{ route('admin.coupons') }}" class="text-xs font-bold text-primary-600 hover:text-primary-800 bg-primary-50 px-3 py-1.5 rounded-xl transition">Manage Coupons</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-white">
                <tr>
                    <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Value</th>
                    <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Min Spend</th>
                    <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Expires</th>
                    <th class="px-6 py-4 text-center text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($this->couponUsageReport as $coupon)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <span class="font-mono text-sm font-black text-gray-900 bg-gray-100 px-2 py-0.5 rounded-lg">{{ $coupon->code }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-xs font-bold capitalize px-2 py-0.5 rounded-full
                                {{ $coupon->type === 'percent' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700' }}">
                                {{ $coupon->type }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-black text-gray-900">
                            {{ $coupon->type === 'percent' ? $coupon->value . '%' : '৳' . number_format($coupon->value, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right text-sm text-gray-600">
                            {{ $coupon->min_spend ? '৳' . number_format($coupon->min_spend, 2) : '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $coupon->expires_at ? \Carbon\Carbon::parse($coupon->expires_at)->format('d M Y') : 'No expiry' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if(!$coupon->is_active)
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-500 text-[10px] font-bold rounded-full uppercase">Inactive</span>
                            @elseif($coupon->expires_at && \Carbon\Carbon::parse($coupon->expires_at)->isPast())
                                <span class="px-2 py-0.5 bg-red-100 text-red-600 text-[10px] font-bold rounded-full uppercase">Expired</span>
                            @else
                                <span class="px-2 py-0.5 bg-green-100 text-green-700 text-[10px] font-bold rounded-full uppercase">Active</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center text-sm text-gray-400">No coupons found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

</div>

{{-- Dispatch chart update events when period changes --}}
<script>
    document.addEventListener('livewire:initialized', () => {
        Livewire.on('chartDataUpdated', (data) => {
            // handled by Alpine x-data listener above
        });
    });
</script>

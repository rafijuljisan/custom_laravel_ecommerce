<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; }

    body {
        font-family: sans-serif;
        font-size: 11px;
        color: #1f2937;
        background: #ffffff;
    }

    /* ── Header ── */
    .header {
        background-color: #4f46e5;
        color: #ffffff;
        padding: 28px 32px 24px 32px;
    }
    .store-name {
        font-size: 22px;
        font-weight: 700;
    }
    .report-label {
        font-size: 10px;
        color: #c7d2fe;
        margin-top: 3px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .period-badge {
        display: inline-block;
        background-color: rgba(255,255,255,0.2);
        border-radius: 5px;
        padding: 3px 10px 3px 10px;
        font-size: 9px;
        font-weight: 700;
        color: #ffffff;
        text-transform: uppercase;
        margin-top: 6px;
    }
    .header-meta {
        font-size: 10px;
        color: #c7d2fe;
        line-height: 1.7;
        text-align: right;
    }
    .header-table { width: 100%; }
    .header-table td { vertical-align: top; }

    /* ── KPI Row ── */
    .kpi-row {
        background-color: #f8fafc;
        padding: 18px 32px 18px 32px;
        border-bottom: 1px solid #e5e7eb;
    }
    .kpi-table { width: 100%; }
    .kpi-cell {
        width: 25%;
        text-align: center;
        padding: 10px 8px 10px 8px;
        border-right: 1px solid #e5e7eb;
    }
    .kpi-cell-last {
        width: 25%;
        text-align: center;
        padding: 10px 8px 10px 8px;
    }
    .kpi-value {
        font-size: 17px;
        font-weight: 700;
        color: #4f46e5;
    }
    .kpi-label {
        font-size: 9px;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #6b7280;
        margin-top: 3px;
    }

    /* ── Sections ── */
    .section { padding: 18px 32px 0px 32px; }
    .section-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #4f46e5;
        border-bottom: 2px solid #4f46e5;
        padding-bottom: 5px;
        margin-bottom: 10px;
    }
    .spacer { height: 18px; }

    /* ── Data Tables ── */
    table.data { width: 100%; border-collapse: collapse; font-size: 10px; }
    table.data thead tr { background-color: #4f46e5; }
    table.data thead th {
        padding: 7px 10px 7px 10px;
        text-align: left;
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #ffffff;
    }
    table.data thead th.right { text-align: right; }
    table.data tbody tr { border-bottom: 1px solid #f3f4f6; }
    table.data tbody tr.even { background-color: #f9fafb; }
    table.data tbody td { padding: 7px 10px 7px 10px; vertical-align: middle; }
    table.data tbody td.right { text-align: right; }
    table.data tbody td.bold { font-weight: 700; }
    table.data tbody td.primary { color: #4f46e5; font-weight: 700; }
    table.data tbody td.muted { color: #9ca3af; font-size: 9px; }
    table.data tfoot tr { border-top: 2px solid #e5e7eb; }
    table.data tfoot td { padding: 7px 10px 7px 10px; font-weight: 700; }
    table.data tfoot td.right { text-align: right; }
    table.data tfoot td.primary { color: #4f46e5; }

    /* ── Badges ── */
    .badge {
        display: inline;
        padding: 2px 6px 2px 6px;
        border-radius: 8px;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .badge-pending    { background-color: #fef3c7; color: #92400e; }
    .badge-processing { background-color: #e0e7ff; color: #3730a3; }
    .badge-shipped    { background-color: #ede9fe; color: #5b21b6; }
    .badge-delivered  { background-color: #d1fae5; color: #065f46; }
    .badge-cancelled  { background-color: #fee2e2; color: #991b1b; }
    .badge-paid       { background-color: #d1fae5; color: #065f46; }
    .badge-unpaid     { background-color: #fee2e2; color: #991b1b; }
    .badge-refunded   { background-color: #fef3c7; color: #92400e; }

    /* ── Footer ── */
    .footer {
        margin-top: 20px;
        padding: 12px 32px 12px 32px;
        background-color: #f8fafc;
        border-top: 1px solid #e5e7eb;
        font-size: 9px;
        color: #9ca3af;
        text-align: center;
    }

    /* ── Two col layout ── */
    .two-col { width: 100%; }
    .two-col td { width: 50%; vertical-align: top; }
    .two-col td.left  { padding-right: 10px; }
    .two-col td.right-col { padding-left: 10px; }
</style>
</head>
<body>

{{-- ── HEADER ── --}}
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="store-name">{{ \App\Models\Setting::get('store_name', 'ShopAdmin') }}</div>
                <div class="report-label">Sales &amp; Analytics Report</div>
                <div class="period-badge">{{ ucfirst($period) }} &nbsp;·&nbsp; {{ $dateFrom }} → {{ $dateTo }}</div>
            </td>
            <td>
                <div class="header-meta">
                    Generated: {{ now()->format('d M Y, H:i') }}<br>
                    By: {{ auth()->user()->name }}<br>
                    {{ auth()->user()->email }}
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- ── KPI SUMMARY ── --}}
<div class="kpi-row">
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-value">&#2547;{{ number_format($kpis['revenue'], 2) }}</div>
                <div class="kpi-label">Total Revenue</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-value">{{ number_format($kpis['orders']) }}</div>
                <div class="kpi-label">Total Orders</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-value">&#2547;{{ number_format($kpis['avg_order'], 2) }}</div>
                <div class="kpi-label">Avg. Order Value</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-value">{{ number_format($kpis['new_customers']) }}</div>
                <div class="kpi-label">New Customers</div>
            </td>
        </tr>
    </table>
</div>

<div class="spacer"></div>

{{-- ── TWO COLUMN: Status Breakdown + Payment Methods ── --}}
<div class="section">
    <div class="section-title">Order Overview</div>
    <table class="two-col">
        <tr>
            {{-- Order Status --}}
            <td class="left">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th class="right">Count</th>
                            <th class="right">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $statuses = ['pending','processing','shipped','delivered','cancelled'];
                        @endphp
                        @foreach($statuses as $idx => $s)
                            @php $info = $orderStatus[$s] ?? ['count'=>0,'percentage'=>0]; @endphp
                            <tr class="{{ $idx % 2 === 1 ? 'even' : '' }}">
                                <td><span class="badge badge-{{ $s }}">{{ $s }}</span></td>
                                <td class="right bold">{{ $info['count'] }}</td>
                                <td class="right">{{ $info['percentage'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="bold">Total</td>
                            <td class="right primary">{{ $orderStatus['total'] ?? 0 }}</td>
                            <td class="right">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </td>

            {{-- Payment Methods --}}
            <td class="right-col">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th class="right">Orders</th>
                            <th class="right">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($paymentMethods as $idx => $pm)
                            <tr class="{{ $idx % 2 === 1 ? 'even' : '' }}">
                                <td class="bold">{{ ucfirst($pm->payment_method ?? 'Unknown') }}</td>
                                <td class="right">{{ $pm->count }}</td>
                                <td class="right primary">&#2547;{{ number_format($pm->revenue, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted" style="text-align:center;padding:12px;">No data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>
</div>

<div class="spacer"></div>

{{-- ── BEST SELLING PRODUCTS ── --}}
<div class="section">
    <div class="section-title">Best Selling Products</div>
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="right">Units Sold</th>
                <th class="right">Orders</th>
                <th class="right">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bestProducts as $i => $item)
                <tr class="{{ $i % 2 === 1 ? 'even' : '' }}">
                    <td class="muted">{{ $i + 1 }}</td>
                    <td class="bold">{{ $item->product_name }}</td>
                    <td class="right bold">{{ number_format($item->total_qty) }}</td>
                    <td class="right">{{ number_format($item->order_count) }}</td>
                    <td class="right primary">&#2547;{{ number_format($item->total_revenue, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:#9ca3af;text-align:center;padding:16px;">No sales in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="spacer"></div>

{{-- ── RECENT ORDERS ── --}}
<div class="section">
    <div class="section-title">Orders in Period (Latest 30)</div>
    <table class="data">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>City</th>
                <th>Date</th>
                <th class="right">Total</th>
                <th>Status</th>
                <th>Payment</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $i => $order)
                <tr class="{{ $i % 2 === 1 ? 'even' : '' }}">
                    <td class="bold primary">{{ $order->order_number }}</td>
                    <td>
                        {{ $order->customer_name }}<br>
                        <span class="muted">{{ $order->customer_email }}</span>
                    </td>
                    <td>{{ $order->city ?? '—' }}</td>
                    <td>{{ $order->created_at->format('d M y') }}</td>
                    <td class="right primary">&#2547;{{ number_format($order->total, 2) }}</td>
                    <td><span class="badge badge-{{ $order->status }}">{{ $order->status }}</span></td>
                    <td><span class="badge badge-{{ $order->payment_status }}">{{ $order->payment_status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:16px;">No orders in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- ── TOP CITIES ── --}}
@if($cities->isNotEmpty())
<div class="spacer"></div>
<div class="section">
    <div class="section-title">Top Cities</div>
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>City</th>
                <th class="right">Orders</th>
                <th class="right">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cities as $i => $city)
                <tr class="{{ $i % 2 === 1 ? 'even' : '' }}">
                    <td class="muted">{{ $i + 1 }}</td>
                    <td class="bold">{{ $city->city }}</td>
                    <td class="right">{{ $city->order_count }}</td>
                    <td class="right primary">&#2547;{{ number_format($city->revenue, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

{{-- ── FOOTER ── --}}
<div class="spacer"></div>
<div class="footer">
    {{ \App\Models\Setting::get('store_name', 'ShopAdmin') }} · Confidential Report ·
    Generated {{ now()->format('d M Y H:i') }} ·
    Period: {{ $dateFrom }} to {{ $dateTo }}
</div>

</body>
</html>

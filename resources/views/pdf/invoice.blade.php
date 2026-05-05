<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    /* ── Reset & Base ───────────────────────────────────────────────────────── */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'dejavusans', 'DejaVu Sans', sans-serif;
        font-size: 10pt;
        color: #1a1a2e;
        background: #ffffff;
        line-height: 1.5;
    }

    /* ── Layout helpers ─────────────────────────────────────────────────────── */
    .w-full  { width: 100%; }
    .mt-4    { margin-top: 16px; }
    .mt-6    { margin-top: 24px; }
    .mt-8    { margin-top: 32px; }
    .mb-1    { margin-bottom: 4px; }
    .mb-2    { margin-bottom: 8px; }
    .text-right  { text-align: right; }
    .text-center { text-align: center; }
    .text-left   { text-align: left; }

    /* ── Header band ────────────────────────────────────────────────────────── */
    .header-band {
        background: #1a1a2e;
        color: #ffffff;
        padding: 22px 24px;
        border-radius: 6px 6px 0 0;
    }

    .header-table { width: 100%; border-collapse: collapse; }
    .header-table td { vertical-align: middle; }

    .brand-name {
        font-size: 22pt;
        font-weight: bold;
        color: #ffffff;
        letter-spacing: 0.5px;
    }

    .brand-tagline {
        font-size: 8pt;
        color: #a0aec0;
        margin-top: 2px;
    }

    .invoice-label {
        font-size: 20pt;
        font-weight: bold;
        color: #7c83fd;
        text-align: right;
        letter-spacing: 1px;
    }

    .invoice-meta {
        font-size: 8pt;
        color: #cbd5e0;
        text-align: right;
        margin-top: 4px;
    }

    /* ── Status badge ───────────────────────────────────────────────────────── */
    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 7.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .status-paid       { background: #c6f6d5; color: #22543d; }
    .status-pending    { background: #fefcbf; color: #744210; }
    .status-processing { background: #bee3f8; color: #2a4365; }
    .status-cancelled  { background: #fed7d7; color: #742a2a; }
    .status-shipped    { background: #e9d8fd; color: #44337a; }
    .status-delivered  { background: #c6f6d5; color: #22543d; }

    /* ── Info cards row ─────────────────────────────────────────────────────── */
    .info-row { width: 100%; border-collapse: collapse; margin-top: 18px; }
    .info-row td { vertical-align: top; padding: 0 6px; }
    .info-row td:first-child { padding-left: 0; }
    .info-row td:last-child  { padding-right: 0; }

    .info-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 14px 16px;
        height: 100%;
    }

    .info-card-title {
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #718096;
        margin-bottom: 8px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 5px;
    }

    .info-card p {
        font-size: 9pt;
        color: #2d3748;
        margin-bottom: 2px;
    }

    .info-card .name {
        font-size: 10pt;
        font-weight: bold;
        color: #1a202c;
    }

    /* ── Items table ────────────────────────────────────────────────────────── */
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .items-table thead tr {
        background: #1a1a2e;
        color: #ffffff;
    }

    .items-table thead th {
        padding: 10px 12px;
        font-size: 8pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .items-table thead th:first-child { border-radius: 6px 0 0 0; }
    .items-table thead th:last-child  { border-radius: 0 6px 0 0; }

    .items-table tbody tr { border-bottom: 1px solid #edf2f7; }
    .items-table tbody tr:nth-child(even) { background: #f8fafc; }
    .items-table tbody tr:last-child { border-bottom: 2px solid #e2e8f0; }

    .items-table tbody td {
        padding: 11px 12px;
        font-size: 9.5pt;
        color: #2d3748;
        vertical-align: middle;
    }

    .product-name  { font-weight: bold; color: #1a202c; }
    .product-variant { font-size: 8pt; color: #718096; margin-top: 2px; }
    .product-sku   { font-size: 7.5pt; color: #a0aec0; margin-top: 1px; font-family: monospace; }

    /* ── Totals block ───────────────────────────────────────────────────────── */
    .totals-table {
        width: 260px;
        border-collapse: collapse;
        margin-left: auto;
        margin-top: 16px;
    }

    .totals-table td {
        padding: 5px 10px;
        font-size: 9.5pt;
    }

    .totals-table .label { color: #718096; }
    .totals-table .value { text-align: right; font-weight: bold; color: #2d3748; }

    .totals-table .divider td {
        border-top: 1px solid #e2e8f0;
        padding-top: 8px;
    }

    .totals-table .grand-total td {
        background: #1a1a2e;
        color: #ffffff;
        font-size: 11pt;
        font-weight: bold;
        padding: 10px 12px;
        border-radius: 0 0 6px 6px;
    }

    .totals-table .grand-total .value { color: #7c83fd; }

    .discount-row .label,
    .discount-row .value { color: #38a169; }

    /* ── Notes ──────────────────────────────────────────────────────────────── */
    .notes-box {
        background: #fffbeb;
        border: 1px solid #f6e05e;
        border-left: 4px solid #f6ad55;
        border-radius: 4px;
        padding: 10px 14px;
        margin-top: 20px;
        font-size: 9pt;
        color: #744210;
    }

    /* ── Footer ─────────────────────────────────────────────────────────────── */
    .footer {
        margin-top: 32px;
        border-top: 1px solid #e2e8f0;
        padding-top: 12px;
        text-align: center;
        font-size: 8pt;
        color: #a0aec0;
    }

    .footer strong { color: #718096; }

    /* ── Watermark for unpaid ────────────────────────────────────────────────── */
    .watermark {
        position: fixed;
        top: 40%;
        left: 15%;
        font-size: 64pt;
        font-weight: bold;
        color: rgba(200, 0, 0, 0.07);
        transform: rotate(-30deg);
        z-index: -1;
        letter-spacing: 4px;
    }

    /* ── Utility ────────────────────────────────────────────────────────────── */
    .taka { font-family: 'dejavusans', sans-serif; }
    .mono { font-family: monospace; }
</style>
</head>
<body>

    {{-- ── Unpaid watermark ──────────────────────────────────────────────── --}}
    @if (!in_array($order->payment_status ?? '', ['paid', 'completed']))
        <div class="watermark">UNPAID</div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         HEADER BAND
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="header-band">
        <table class="header-table">
            <tr>
                <td style="width:60%">
                    <div class="brand-name">{{ config('app.name', 'ShopName') }}</div>
                    <div class="brand-tagline">{{ config('app.url') }}</div>
                </td>
                <td style="width:40%">
                    <div class="invoice-label">INVOICE</div>
                    <div class="invoice-meta">
                        #{{ $order->invoice_number ?? $order->id }}<br>
                        Issued: {{ $order->created_at->format('d M Y') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         INFO CARDS ROW  (Bill To | Ship To | Order Details)
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="info-row">
        <tr>
            {{-- Bill To --}}
            <td style="width:33%">
                <div class="info-card">
                    <div class="info-card-title">Bill To</div>
                    <p class="name">{{ $order->user->name ?? $order->customer_name }}</p>
                    <p>{{ $order->user->email ?? $order->customer_email }}</p>
                    @if ($order->user?->phone ?? $order->customer_phone)
                        <p>{{ $order->user?->phone ?? $order->customer_phone }}</p>
                    @endif
                </div>
            </td>

            {{-- Ship To --}}
            <td style="width:33%">
                <div class="info-card">
                    <div class="info-card-title">Ship To</div>
                    @php $addr = $order->shippingAddress ?? null; @endphp
                    @if ($addr)
                        <p class="name">{{ $addr->name ?? ($order->user->name ?? '') }}</p>
                        <p>{{ $addr->address_line_1 }}</p>
                        @if (!empty($addr->address_line_2))
                            <p>{{ $addr->address_line_2 }}</p>
                        @endif
                        <p>{{ $addr->city }}@if($addr->state), {{ $addr->state }}@endif {{ $addr->postal_code }}</p>
                        <p>{{ $addr->country }}</p>
                    @else
                        <p style="color:#a0aec0">No shipping address on record.</p>
                    @endif
                </div>
            </td>

            {{-- Order Details --}}
            <td style="width:34%">
                <div class="info-card">
                    <div class="info-card-title">Order Details</div>
                    <p><strong>Order #:</strong> <span class="mono">{{ $order->order_number ?? $order->id }}</span></p>
                    <p><strong>Date:</strong> {{ $order->created_at->format('d M Y, h:i A') }}</p>
                    <p style="margin-top:6px">
                        <strong>Status:</strong>
                        @php
                            $statusClass = match(strtolower($order->status ?? '')) {
                                'paid', 'completed', 'delivered' => 'status-paid',
                                'pending'                        => 'status-pending',
                                'processing'                     => 'status-processing',
                                'cancelled', 'refunded'          => 'status-cancelled',
                                'shipped'                        => 'status-shipped',
                                default                          => 'status-pending',
                            };
                        @endphp
                        <span class="status-badge {{ $statusClass }}">
                            {{ ucfirst($order->status ?? 'Pending') }}
                        </span>
                    </p>
                    @if (!empty($order->payment_method))
                        <p style="margin-top:4px"><strong>Payment:</strong> {{ ucfirst($order->payment_method) }}</p>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         ITEMS TABLE
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="text-align:left; width:5%">#</th>
                <th style="text-align:left; width:43%">Product</th>
                <th style="text-align:center; width:12%">Qty</th>
                <th style="text-align:right; width:18%">Unit Price</th>
                <th style="text-align:right; width:22%">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $i => $item)
                @php
                    $unitPrice  = $item->unit_price ?? $item->price ?? 0;
                    $lineTotal  = $unitPrice * $item->quantity;
                    $productImg = $item->product?->images
                                    ->firstWhere('is_primary', true)
                                    ?->url
                                ?? $item->product?->images->first()?->url
                                ?? null;
                @endphp
                <tr>
                    <td style="color:#a0aec0">{{ $i + 1 }}</td>
                    <td>
                        <div class="product-name">{{ $item->product_name ?? $item->product?->name }}</div>
                        @if (!empty($item->variant) || $item->variant?->attribute_name)
                            <div class="product-variant">
                                {{ is_string($item->variant)
                                    ? $item->variant
                                    : ($item->variant?->attribute_name . ': ' . $item->variant?->attribute_value) }}
                            </div>
                        @endif
                        @if (!empty($item->sku ?? $item->variant?->sku))
                            <div class="product-sku">SKU: {{ $item->sku ?? $item->variant?->sku }}</div>
                        @endif
                    </td>
                    <td style="text-align:center">{{ $item->quantity }}</td>
                    <td style="text-align:right" class="taka">&#2547;{{ number_format($unitPrice, 2) }}</td>
                    <td style="text-align:right; font-weight:bold" class="taka">&#2547;{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         TOTALS BLOCK
    ══════════════════════════════════════════════════════════════════════ --}}
    @php
        $subtotal        = $order->subtotal        ?? $order->items->sum(fn($i) => ($i->unit_price ?? $i->price ?? 0) * $i->quantity);
        $discountAmount  = $order->discount_amount  ?? 0;
        $shippingAmount  = $order->shipping_amount  ?? $order->shipping_cost ?? 0;
        $taxAmount       = $order->tax_amount       ?? 0;
        $grandTotal      = $order->total_amount     ?? $order->total ?? ($subtotal - $discountAmount + $shippingAmount + $taxAmount);
    @endphp

    <table class="totals-table">
        <tr>
            <td class="label">Subtotal</td>
            <td class="value taka">&#2547;{{ number_format($subtotal, 2) }}</td>
        </tr>

        @if ($discountAmount > 0)
            <tr class="discount-row">
                <td class="label">Discount
                    @if (!empty($order->coupon_code))
                        <span style="font-size:8pt">({{ $order->coupon_code }})</span>
                    @endif
                </td>
                <td class="value taka">- &#2547;{{ number_format($discountAmount, 2) }}</td>
            </tr>
        @endif

        @if ($shippingAmount > 0)
            <tr>
                <td class="label">Shipping</td>
                <td class="value taka">&#2547;{{ number_format($shippingAmount, 2) }}</td>
            </tr>
        @elseif ($shippingAmount == 0)
            <tr>
                <td class="label">Shipping</td>
                <td class="value" style="color:#38a169">Free</td>
            </tr>
        @endif

        @if ($taxAmount > 0)
            <tr>
                <td class="label">Tax / VAT</td>
                <td class="value taka">&#2547;{{ number_format($taxAmount, 2) }}</td>
            </tr>
        @endif

        <tr class="divider">
            <td colspan="2" style="padding:0; border-top:1px solid #e2e8f0"></td>
        </tr>

        <tr class="grand-total">
            <td class="label" style="color:#ffffff">Total Due</td>
            <td class="value taka">&#2547;{{ number_format($grandTotal, 2) }}</td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         ORDER NOTES (optional)
    ══════════════════════════════════════════════════════════════════════ --}}
    @if (!empty($order->notes) || !empty($order->customer_notes))
        <div class="notes-box">
            <strong>Notes:</strong> {{ $order->notes ?? $order->customer_notes }}
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         THANK-YOU MESSAGE
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="mt-8" style="text-align:center; padding: 14px; background:#f8fafc; border-radius:6px; border:1px solid #e2e8f0">
        <p style="font-size:11pt; font-weight:bold; color:#1a1a2e; margin-bottom:4px">
            Thank you for your purchase!
        </p>
        <p style="font-size:8.5pt; color:#718096">
            Questions? Contact us at
            <strong>{{ config('mail.from.address', 'support@example.com') }}</strong>
        </p>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         FOOTER
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="footer">
        <strong>{{ config('app.name') }}</strong> &bull;
        {{ config('app.url') }} &bull;
        This is a computer-generated invoice and requires no signature.
    </div>

</body>
</html>

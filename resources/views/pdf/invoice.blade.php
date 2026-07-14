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
        font-size: 9.5pt;
        color: #33453a;
        background: #ffffff;
        line-height: 1.5;
    }

    /* Brand palette — pulled from the LikeyShop mark:
       #0B2E1A deep forest green (wordmark) / #6EC13F leaf green (bubble + dots) */

    .mono { font-family: monospace; }
    table { border-collapse: collapse; }

    /* ── Top bar: logo + ribbon ─────────────────────────────────────────────── */
    .top-bar { width: 100%; }
    .top-bar td { vertical-align: top; }

    .logo-img { height: 32px; }
    .brand-name-fallback { font-size: 18pt; font-weight: bold; color: #0B2E1A; }
    .brand-tagline { font-size: 8pt; color: #8a9c8f; margin-top: 4px; }

    .ribbon-body {
        background: #0B2E1A;
        color: #ffffff;
        padding: 11px 26px;
        text-align: center;
        white-space: nowrap;
        border-radius: 4px;
        border-right: 4px solid #6EC13F;
    }
    .ribbon-title { font-size: 13pt; font-weight: bold; letter-spacing: 2px; }
    .ribbon-sub   { font-size: 7.5pt; color: #a9d999; margin-top: 3px; letter-spacing: 0.5px; }

    /* ── Rule under header ─────────────────────────────────────────────────── */
    .rule       { border-top: 2px solid #6EC13F; margin-top: 14px; }
    .rule-thin  { border-top: 1px solid #e2ebdd; }

    /* ── Supplier / Client row ──────────────────────────────────────────────── */
    .party-row { width: 100%; margin-top: 20px; }
    .party-row td { vertical-align: top; width: 50%; padding-right: 20px; }

    .party-label {
        font-size: 8pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #6EC13F;
        margin-bottom: 6px;
    }
    .party-name { font-size: 10.5pt; font-weight: bold; color: #14231a; margin-bottom: 2px; }
    .party-line { font-size: 9pt; color: #5b6b60; margin-bottom: 1px; }
    .ship-note  { font-size: 8pt; color: #8a9c8f; margin-top: 6px; }
    .ship-note strong { color: #33453a; }

    /* ── Meta strip: payment / order# / issue date ──────────────────────────── */
    .meta-strip {
        width: 100%;
        margin-top: 18px;
        border-top: 1px solid #e2ebdd;
        border-bottom: 1px solid #e2ebdd;
    }
    .meta-strip td { padding: 9px 4px; width: 33.33%; }
    .meta-label { font-size: 7pt; text-transform: uppercase; letter-spacing: 0.6px; color: #8a9c8f; }
    .meta-value { font-size: 9.5pt; font-weight: bold; color: #14231a; margin-top: 2px; }

    /* ── Status badge ───────────────────────────────────────────────────────── */
    .status-badge {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 20px;
        font-size: 7.5pt;
        font-weight: bold;
        text-transform: uppercase;
    }
    .status-paid       { background: #DCF3CE; color: #1F5C11; }
    .status-pending    { background: #fef3c7; color: #7a5b06; }
    .status-processing { background: #dbeafe; color: #1e429f; }
    .status-cancelled  { background: #fde0e0; color: #7a1f1f; }
    .status-shipped    { background: #e6e0fb; color: #402a8f; }
    .status-delivered  { background: #DCF3CE; color: #1F5C11; }

    /* ── Items table ────────────────────────────────────────────────────────── */
    .items-table { width: 100%; margin-top: 20px; }

    .items-table thead tr { background: #0B2E1A; color: #ffffff; }
    .items-table thead th {
        padding: 9px 10px;
        font-size: 7.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .items-table tbody tr { border-bottom: 1px solid #eef3ec; }
    .items-table tbody td { padding: 9px 10px; font-size: 9pt; vertical-align: middle; }

    .item-thumb { width: 32px; height: 32px; border-radius: 4px; border: 1px solid #e0e8dc; }
    .product-name    { font-weight: bold; color: #14231a; }
    .product-variant { font-size: 7.5pt; color: #8a9c8f; margin-top: 1px; }
    .product-sku     { font-size: 7pt; color: #b0bdb3; margin-top: 1px; }

    /* ── Notes + totals row ─────────────────────────────────────────────────── */
    .bottom-row { width: 100%; margin-top: 6px; }
    .bottom-row td { vertical-align: top; }

    .notes-cell { width: 55%; padding-right: 16px; }
    .notes-title { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.6px; color: #8a9c8f; margin-bottom: 4px; }
    .notes-text  { font-size: 8.5pt; color: #5b6b60; font-style: italic; }

    .totals-cell { width: 45%; }
    .totals-table { width: 100%; }
    .totals-table td { padding: 4px 0; font-size: 9pt; }
    .totals-table .label { color: #8a9c8f; }
    .totals-table .value { text-align: right; font-weight: bold; color: #33453a; }
    .discount-row .label, .discount-row .value { color: #2f8f1f; }

    .total-bar {
        background: #6EC13F;
        margin-top: 8px;
    }
    .total-bar td {
        padding: 9px 12px;
        font-size: 11pt;
        font-weight: bold;
        color: #0B2E1A;
    }

    /* ── Footer bar ─────────────────────────────────────────────────────────── */
    .footer-bar {
        margin-top: 30px;
        background: #0B2E1A;
        border-radius: 4px;
        width: 100%;
    }
    .footer-bar td {
        padding: 11px 16px;
        text-align: center;
        font-size: 8pt;
        color: #d7ead0;
    }
    .footer-bar .sep { color: #4a6b4e; padding: 0 4px; }
    .footer-bar strong { color: #ffffff; }
    .footer-note { text-align: center; font-size: 7.5pt; color: #a9bcae; margin-top: 8px; }

    /* ── Unpaid watermark ───────────────────────────────────────────────────── */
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
</style>
</head>
<body>

    @php
        $storeName    = \App\Models\Setting::get('store_name', config('app.name', 'ShopName'));
        $storeSlogan  = \App\Models\Setting::get('store_slogan', config('app.url'));
        $storeEmail   = \App\Models\Setting::get('store_email', config('mail.from.address', 'support@example.com'));
        $storePhone   = \App\Models\Setting::get('store_phone', '');
        $storeAddress = \App\Models\Setting::get('store_address', '');
        $storeWebsite = \App\Models\Setting::get('cf_worker_url', config('app.url'));
        $currency     = \App\Models\Setting::get('store_currency', '৳');

        $logoRelative = \App\Models\Setting::get('store_logo', '');
        $logoAbsolute = null;
        $logoWidthPx  = null;
        $logoHeightPx = 32; // fixed render height in the header

        if (!empty($logoRelative)) {
            $candidate = public_path('storage/' . ltrim($logoRelative, '/'));
            if (file_exists($candidate)) {
                // mPDF calculates a missing image width/height by reading the file
                // itself — a corrupt/unreadable image (0 width or height) is exactly
                // what triggers "Division by zero" inside its scaling code. So we
                // validate the image ourselves and pass explicit dimensions instead
                // of ever letting mPDF guess.
                $dims = @getimagesize($candidate);
                if ($dims && (int) $dims[0] > 0 && (int) $dims[1] > 0) {
                    $logoAbsolute = $candidate;
                    $logoWidthPx  = (int) round($logoHeightPx * ($dims[0] / $dims[1]));
                }
            }
        }
    @endphp

    {{-- Unpaid watermark --}}
    @if (!in_array($order->payment_status ?? '', ['paid', 'completed']))
        <div class="watermark">UNPAID</div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         TOP BAR — logo left, flag-style INVOICE ribbon right
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="top-bar">
        <tr>
            <td style="width:55%">
                @if ($logoAbsolute)
                    <img src="{{ $logoAbsolute }}" width="{{ $logoWidthPx }}" height="{{ $logoHeightPx }}" alt="{{ $storeName }}">
                @else
                    <div class="brand-name-fallback">{{ $storeName }}</div>
                @endif
                <div class="brand-tagline">{{ $storeSlogan }}</div>
            </td>
            <td style="width:45%">
                <table style="margin-left:auto">
                    <tr>
                        <td class="ribbon-body">
                            <div class="ribbon-title">INVOICE</div>
                            <div class="ribbon-sub">NO: #{{ $order->invoice_number ?? $order->id }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SUPPLIER / CLIENT
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="party-row">
        <tr>
            <td>
                <div class="party-label">Supplier</div>
                <div class="party-name">{{ $storeName }}</div>
                @if (!empty($storeAddress))
                    <div class="party-line">{{ $storeAddress }}</div>
                @endif
                @if (!empty($storePhone))
                    <div class="party-line">{{ $storePhone }}</div>
                @endif
                <div class="party-line">{{ $storeEmail }}</div>
            </td>
            <td>
                <div class="party-label">Client</div>
                <div class="party-name">{{ $order->user->name ?? $order->customer_name }}</div>
                <div class="party-line">{{ $order->user->email ?? $order->customer_email }}</div>
                @if ($order->user?->phone ?? $order->customer_phone)
                    <div class="party-line">{{ $order->user?->phone ?? $order->customer_phone }}</div>
                @endif

                {{-- Ship-to note. FIX: Checkout::placeOrder() stores shipping_address /
                     city / postal_code as flat columns directly on Order — there is no
                     shippingAddress relation being populated. The old blade only ever
                     read $order->shippingAddress and so silently showed nothing. We now
                     read the flat columns first, with the relation kept as a future-proof
                     fallback if a saved address book is ever added. --}}
                @php $addr = $order->shippingAddress ?? null; @endphp
                @if ($addr)
                    <div class="ship-note">
                        <strong>Ship to:</strong>
                        {{ $addr->address_line_1 }}@if(!empty($addr->address_line_2)), {{ $addr->address_line_2 }}@endif,
                        {{ $addr->city }}@if($addr->state), {{ $addr->state }}@endif {{ $addr->postal_code }}
                        @if (!empty($addr->country)), {{ $addr->country }}@endif
                    </div>
                @elseif (!empty($order->shipping_address))
                    <div class="ship-note">
                        <strong>Ship to:</strong>
                        {{ $order->shipping_address }}, {{ $order->city }}@if(!empty($order->postal_code)) - {{ $order->postal_code }}@endif
                    </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         META STRIP — payment method / order number / issue date
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="meta-strip">
        <tr>
            <td>
                <div class="meta-label">Payment Method</div>
                <div class="meta-value">{{ ucfirst($order->payment_method ?? 'COD') }}</div>
            </td>
            <td>
                <div class="meta-label">Order Number</div>
                <div class="meta-value mono">{{ $order->order_number ?? $order->id }}</div>
            </td>
            <td>
                <div class="meta-label">Issue Date</div>
                <div class="meta-value">{{ $order->created_at->format('d M Y') }}</div>
            </td>
        </tr>
    </table>

    <div style="margin-top:10px">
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
        <span class="status-badge {{ $statusClass }}">{{ ucfirst($order->status ?? 'Pending') }}</span>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         ITEMS TABLE
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="text-align:left; width:52%">Item Description</th>
                <th style="text-align:right; width:16%">Price</th>
                <th style="text-align:center; width:14%">Quantity</th>
                <th style="text-align:right; width:18%">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php
                    // FIX: OrderItem is created with 'unit_price' + 'subtotal' — 'price' was a stale fallback.
                    $unitPrice = $item->unit_price ?? $item->price ?? 0;
                    $lineTotal = $item->subtotal ?? ($unitPrice * $item->quantity);

                    // FIX: the actual column is 'variant_name', not 'variant'/'sku'.
                    $variantText = $item->variant_name
                        ?? (is_string($item->variant ?? null) ? $item->variant : null);
                    $skuText = $item->sku ?? $item->variant?->sku ?? null;

                    $productImgRaw = $item->product?->images
                                        ->firstWhere('is_primary', true)
                                        ?->url
                                    ?? $item->product?->images->first()?->url
                                    ?? null;

                    $productImg = null;
                    if (!empty($productImgRaw)) {
                        $isLocal      = !str_starts_with($productImgRaw, 'http');
                        $candidateImg = $isLocal
                            ? public_path('storage/' . ltrim($productImgRaw, '/'))
                            : $productImgRaw;

                        if (!$isLocal || file_exists($candidateImg)) {
                            // Same guard as the logo above — skip any image mPDF
                            // can't read real dimensions from.
                            $imgDims = @getimagesize($candidateImg);
                            if ($imgDims && (int) $imgDims[0] > 0 && (int) $imgDims[1] > 0) {
                                $productImg = $candidateImg;
                            }
                        }
                    }
                @endphp
                <tr>
                    <td>
                        <table style="width:100%">
                            <tr>
                                @if ($productImg)
                                    <td style="width:40px; padding:0 8px 0 0">
                                        <img src="{{ $productImg }}" class="item-thumb" width="32" height="32">
                                    </td>
                                @endif
                                <td>
                                    <div class="product-name">{{ $item->product_name ?? $item->product?->name }}</div>
                                    @if (!empty($variantText))
                                        <div class="product-variant">{{ $variantText }}</div>
                                    @endif
                                    @if (!empty($skuText))
                                        <div class="product-sku">SKU: {{ $skuText }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="text-align:right">{{ $currency }}{{ number_format($unitPrice, 2) }}</td>
                    <td style="text-align:center">{{ $item->quantity }}</td>
                    <td style="text-align:right; font-weight:bold">{{ $currency }}{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         NOTES + TOTALS
    ══════════════════════════════════════════════════════════════════════ --}}
    @php
        $subtotal       = $order->subtotal ?? $order->items->sum(fn($i) => ($i->unit_price ?? $i->price ?? 0) * $i->quantity);
        $discountAmount = $order->discount_amount ?? 0;
        $shippingAmount = $order->shipping_amount ?? $order->shipping_cost ?? 0;
        $taxAmount      = $order->tax_amount ?? 0;
        $grandTotal     = $order->total_amount ?? $order->total ?? ($subtotal - $discountAmount + $shippingAmount + $taxAmount);
    @endphp

    <table class="bottom-row">
        <tr>
            <td class="notes-cell">
                @if (!empty($order->notes) || !empty($order->customer_notes))
                    <div class="notes-title">Notes</div>
                    <div class="notes-text">{{ $order->notes ?? $order->customer_notes }}</div>
                @endif
            </td>
            <td class="totals-cell">
                <table class="totals-table">
                    <tr>
                        <td class="label">Subtotal</td>
                        <td class="value">{{ $currency }}{{ number_format($subtotal, 2) }}</td>
                    </tr>
                    @if ($discountAmount > 0)
                        <tr class="discount-row">
                            <td class="label">
                                Discount
                                @if (!empty($order->coupon_code))
                                    <span style="font-size:7.5pt">({{ $order->coupon_code }})</span>
                                @endif
                            </td>
                            <td class="value">- {{ $currency }}{{ number_format($discountAmount, 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label">Shipping</td>
                        <td class="value" @if($shippingAmount == 0) style="color:#2f8f1f" @endif>
                            {{ $shippingAmount > 0 ? $currency . number_format($shippingAmount, 2) : 'Free' }}
                        </td>
                    </tr>
                    @if ($taxAmount > 0)
                        <tr>
                            <td class="label">Tax / VAT</td>
                            <td class="value">{{ $currency }}{{ number_format($taxAmount, 2) }}</td>
                        </tr>
                    @endif
                </table>
                <table class="total-bar">
                    <tr>
                        <td>Total</td>
                        <td style="text-align:right">{{ $currency }}{{ number_format($grandTotal, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         FOOTER BAR
    ══════════════════════════════════════════════════════════════════════ --}}
    <table class="footer-bar">
        <tr>
            <td>
                @if (!empty($storePhone))
                    <strong>{{ $storePhone }}</strong><span class="sep">|</span>
                @endif
                <strong>{{ $storeEmail }}</strong>
                @if (!empty($storeWebsite))
                    <span class="sep">|</span><strong>{{ $storeWebsite }}</strong>
                @endif
            </td>
        </tr>
    </table>
    <div class="footer-note">This is a computer-generated invoice and requires no signature.</div>

</body>
</html>

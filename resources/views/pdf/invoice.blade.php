<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    /* ── Reset & Base ───────────────────────────────────────────────────────── */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'notosansbengali', sans-serif;
        font-size: 10pt;
        color: #374151; /* Gray 700 */
        background: #ffffff;
        line-height: 1.5;
    }

    table { border-collapse: collapse; width: 100%; }
    th, td { vertical-align: top; }

    /* ── Typography & Colors ────────────────────────────────────────────────── */
    .text-gray-400 { color: #9ca3af; }
    .text-gray-500 { color: #6b7280; }
    .text-gray-600 { color: #4b5563; }
    .text-gray-800 { color: #1f2937; }
    .text-red-500  { color: #ef4444; }
    .text-purple-600 { color: #7c3aed; }

    .font-bold { font-weight: bold; }
    .text-sm { font-size: 9pt; }
    .text-xs { font-size: 8pt; }
    .text-lg { font-size: 12pt; }
    .uppercase { text-transform: uppercase; }

    /* ── Top Header ─────────────────────────────────────────────────────────── */
    .invoice-title {
        font-size: 22pt;
        font-weight: bold;
        color: #111827;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .badge {
        display: inline-block;
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 8.5pt;
        font-weight: bold;
        text-transform: uppercase;
    }
    .badge-delivered { background: #10b981; color: #ffffff; }
    .badge-pending   { background: #f59e0b; color: #ffffff; }
    .badge-processing{ background: #3b82f6; color: #ffffff; }
    .badge-shipped   { background: #8b5cf6; color: #ffffff; }
    .badge-cancelled { background: #ef4444; color: #ffffff; }
    .badge-purple    { background: #ede9fe; color: #7c3aed; } /* Light purple for tracking */

    .store-info {
        text-align: right;
        font-size: 9pt;
        color: #6b7280;
        line-height: 1.4;
    }
    .logo-img { max-height: 36px; margin-bottom: 6px; }

    hr.divider {
        border: 0;
        border-bottom: 1px solid #e5e7eb;
        margin: 20px 0;
    }

    /* ── Meta Row ───────────────────────────────────────────────────────────── */
    .meta-label {
        font-size: 8.5pt;
        font-weight: bold;
        color: #6b7280;
        text-transform: uppercase;
        margin-bottom: 4px;
        letter-spacing: 0.5px;
    }
    .meta-value {
        font-size: 10pt;
        color: #1f2937;
    }

    /* ── Items Table ────────────────────────────────────────────────────────── */
    .items-table {
        margin-top: 20px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
    }
    .items-table th {
        background-color: #f9fafb;
        color: #6b7280;
        font-size: 8pt;
        font-weight: bold;
        text-transform: uppercase;
        padding: 12px 15px;
        border-bottom: 1px solid #e5e7eb;
    }
    .items-table td {
        padding: 12px 15px;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: middle;
    }
    .items-table tbody tr:last-child td { border-bottom: none; }

    /* ── Summary Box ────────────────────────────────────────────────────────── */
    .summary-box {
        background-color: #f3f4f6;
        border-radius: 8px;
        padding: 20px;
        margin-top: 20px;
    }
    .summary-value {
        font-size: 11pt;
        color: #4b5563;
        font-weight: bold;
        margin-top: 5px;
    }

    /* ── Tracking Box ───────────────────────────────────────────────────────── */
    .tracking-wrapper {
        background-color: #f3f4f6;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
    }
    .tracking-title {
        font-size: 11pt;
        font-weight: bold;
        color: #111827;
        margin-bottom: 12px;
    }
    /* mPDF uses cellspacing as border-spacing equivalent */
    .tracking-grid td {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px;
        width: 25%;
    }

    /* Watermark is now rendered natively by mPDF (see InvoiceController::download())
       instead of via CSS, because mPDF does not reliably honor rgba()/opacity on
       position:fixed text — it was rendering as a solid opaque block. */
</style>
</head>
<body>

    @php
        $storeName    = \App\Models\Setting::get('store_name', config('app.name', 'ShopName'));
        $storeEmail   = \App\Models\Setting::get('store_email', config('mail.from.address', 'support@example.com'));
        $storePhone   = \App\Models\Setting::get('store_phone', '');
        $storeAddress = \App\Models\Setting::get('store_address', '');
        // cf_worker_url is the Facebook Conversions API worker endpoint, not a
        // customer-facing URL — it should never be shown on the invoice.
        $storeWebsite = config('app.url');
        $currency     = \App\Models\Setting::get('store_currency', '৳');

        $logoRelative = \App\Models\Setting::get('store_logo', '');
        $logoAbsolute = null;
        $logoWidthPx  = null;
        $logoHeightPx = 36;

        if (!empty($logoRelative)) {
            $candidate = public_path('storage/' . ltrim($logoRelative, '/'));
            if (file_exists($candidate)) {
                $dims = @getimagesize($candidate);
                if ($dims && (int) $dims[0] > 0 && (int) $dims[1] > 0) {
                    $logoAbsolute = $candidate;
                    $logoWidthPx  = (int) round($logoHeightPx * ($dims[0] / $dims[1]));
                }
            }
        }

        $statusClass = match(strtolower($order->status ?? '')) {
            'delivered', 'completed' => 'badge-delivered',
            'pending'                => 'badge-pending',
            'processing'             => 'badge-processing',
            'shipped'                => 'badge-shipped',
            'cancelled', 'returned'  => 'badge-cancelled',
            default                  => 'badge-pending',
        };
    @endphp

    {{-- ══════════════════════════════════════════════════════════════════════
         HEADER
    ══════════════════════════════════════════════════════════════════════ --}}
    <table width="100%">
        <tr>
            <td width="50%">
                <div class="invoice-title">INVOICE</div>
                <div style="font-size: 9pt; color: #6b7280; font-weight: bold;">
                    STATUS <span class="badge {{ $statusClass }}">{{ ucfirst($order->status ?? 'Pending') }}</span>
                </div>
            </td>
            <td width="50%" class="store-info">
                @if ($logoAbsolute)
                    <img src="{{ $logoAbsolute }}" width="{{ $logoWidthPx }}" height="{{ $logoHeightPx }}" alt="{{ $storeName }}" class="logo-img"><br>
                @else
                    <div style="font-size: 16pt; font-weight: bold; color: #10b981; margin-bottom: 6px;">{{ $storeName }}</div>
                @endif

                @if (!empty($storeAddress)) <div>{{ $storeAddress }}</div> @endif
                @if (!empty($storePhone)) <div>{{ $storePhone }}</div> @endif
                <div>{{ $storeEmail }}</div>
                @if (!empty($storeWebsite)) <div>{{ $storeWebsite }}</div> @endif
            </td>
        </tr>
    </table>

    <hr class="divider">

    {{-- ══════════════════════════════════════════════════════════════════════
         META INFO ROW (Date, Invoice No, Invoice To)
    ══════════════════════════════════════════════════════════════════════ --}}
    <table width="100%">
        <tr>
            <td width="25%">
                <div class="meta-label">Date</div>
                <div class="meta-value">{{ $order->created_at->format('M j, Y') }}</div>
            </td>
            <td width="25%">
                <div class="meta-label">Invoice No</div>
                <div class="meta-value">#{{ $order->invoice_number ?? $order->id }}</div>
            </td>
            <td width="50%" style="text-align: right;">
                <div class="meta-label">Invoice To</div>
                <div class="meta-value font-bold">{{ $order->user->name ?? $order->customer_name }}</div>
                <div style="font-size: 9pt; color: #6b7280; margin-top: 2px;">
                    @if ($order->user?->phone ?? $order->customer_phone)
                        {{ $order->user?->phone ?? $order->customer_phone }}<br>
                    @endif

                    @php $addr = $order->shippingAddress ?? null; @endphp
                    @if ($addr)
                        {{ $addr->address_line_1 }}@if(!empty($addr->address_line_2)), {{ $addr->address_line_2 }}@endif<br>
                        {{ $addr->city }}@if($addr->state), {{ $addr->state }}@endif {{ $addr->postal_code }}
                    @elseif (!empty($order->shipping_address))
                        {{ $order->shipping_address }}<br>
                        {{ $order->city }}@if(!empty($order->postal_code)) - {{ $order->postal_code }}@endif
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
                <th style="text-align: left; width: 8%;">SR.</th>
                <th style="text-align: left; width: 47%;">Product Title</th>
                <th style="text-align: center; width: 15%;">Quantity</th>
                <th style="text-align: right; width: 15%;">Item Price</th>
                <th style="text-align: right; width: 15%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                @php
                    $unitPrice = $item->unit_price ?? $item->price ?? 0;
                    $lineTotal = $item->subtotal ?? ($unitPrice * $item->quantity);
                    $variantText = $item->variant_name ?? (is_string($item->variant ?? null) ? $item->variant : null);
                @endphp
                <tr>
                    <td class="text-gray-500">{{ $index + 1 }}</td>
                    <td>
                        <span class="font-bold text-gray-800">{{ $item->product_name ?? $item->product?->name }}</span>
                        @if (!empty($variantText))
                            <br><span style="font-size: 8pt; color: #6b7280;">{{ $variantText }}</span>
                        @endif
                    </td>
                    <td style="text-align: center;" class="font-bold text-gray-800">{{ $item->quantity }}</td>
                    <td style="text-align: right;" class="text-gray-800">{{ $currency }}{{ number_format($unitPrice, 2) }}</td>
                    <td style="text-align: right; font-weight: bold;" class="text-red-500">{{ $currency }}{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ══════════════════════════════════════════════════════════════════════
         SUMMARY TOTALS BOX
    ══════════════════════════════════════════════════════════════════════ --}}
    @php
        $subtotal       = (float) $order->subtotal;
        $shippingAmount = (float) $order->shipping_cost;
        $grandTotal     = (float) $order->total;

        $approved       = $order->adjustments()->approved()->get();
        $adjustedAmount = (float) $approved->where('refund_status', 'none')->sum('amount');
        $refundPaid     = (float) $approved->where('refund_status', 'paid')->sum('refund_amount');
        $refundDue      = (float) $approved->where('refund_status', 'due')->sum('refund_amount');
        $discountAmount = max(0, round($subtotal + $shippingAmount - $grandTotal - $adjustedAmount, 2));
    @endphp

    @if ($adjustedAmount > 0 || $refundPaid > 0 || $refundDue > 0)
        <div style="margin-top: 15px; text-align: right; font-size: 9pt;">
            @if ($adjustedAmount > 0) <div>Adjustment: -{{ $currency }}{{ number_format($adjustedAmount, 2) }}</div> @endif
            @if ($refundPaid > 0) <div>Refunded: {{ $currency }}{{ number_format($refundPaid, 2) }}</div> @endif
            @if ($refundDue > 0) <div>Refund due: {{ $currency }}{{ number_format($refundDue, 2) }}</div> @endif
        </div>
    @endif

    <div class="summary-box">
        <table width="100%">
            <tr>
                <td width="25%">
                    <div class="meta-label">Payment Method</div>
                    <div class="summary-value">{{ ucfirst($order->payment_method ?? 'Cash') }}</div>
                </td>
                <td width="25%">
                    <div class="meta-label">Shipping Cost</div>
                    <div class="summary-value">{{ $currency }}{{ number_format($shippingAmount, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="meta-label">Discount</div>
                    <div class="summary-value">{{ $currency }}{{ number_format($discountAmount, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="meta-label">Total Amount</div>
                    <div class="summary-value text-red-500" style="font-size: 14pt;">{{ $currency }}{{ number_format($grandTotal, 2) }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         DELIVERY & TRACKING MODULE
    ══════════════════════════════════════════════════════════════════════ --}}
    @if ($order->tracking_number || $order->courier)
    <div class="tracking-wrapper">
        <div class="tracking-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: -3px; margin-right: 4px;"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
            Delivery & Tracking
        </div>

        <table width="100%" cellpadding="0" cellspacing="12" class="tracking-grid">
            <tr>
                <td valign="top">
                    <div class="text-gray-500 text-xs mb-2">Tracking ID</div>
                    <div class="text-purple-600 font-bold text-sm" style="word-break: break-all;">
                        {{ $order->tracking_number ?? 'N/A' }}
                    </div>
                </td>
                <td valign="top">
                    <div class="text-gray-500 text-xs mb-2">Tracking Status</div>
                    <div>
                        <span class="badge badge-purple" style="margin-top: 4px;">
                            {{ ucfirst($order->courier_status ?? $order->status) }}
                        </span>
                    </div>
                </td>
                <td valign="top">
                    <div class="text-gray-500 text-xs mb-2">Delivery Partner</div>
                    <div class="font-bold text-sm text-gray-800">
                        {{ ucfirst($order->courier ?? 'Standard') }}
                    </div>
                </td>
                <td valign="top">
                    <div class="text-gray-500 text-xs mb-2">Last Updated At</div>
                    <div class="font-bold text-sm text-gray-800">
                        {{ $order->updated_at->format('M j, Y') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>
    @endif

</body>
</html>

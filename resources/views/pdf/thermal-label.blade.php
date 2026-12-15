<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: notosansbengali, sans-serif; font-size: 7pt; color: #111; }

    /* Fixed height (smaller than the usable page height of 71.2mm) so a label
       can never spill onto a second blank page, whatever the address length. */
    .label {
        width: 100%;
        height: 70mm;
        overflow: hidden;
    }

    /* mPDF's default <barcode> padding (1.5mm) would break the size maths below */
    barcode { padding: 0; margin: 0; }

    .barcode-box { text-align: center; padding-top: 0.6mm; }
    .barcode-box .consignment-text {
        font-size: {{ $size === '3x3' ? '10pt' : '9pt' }}; font-weight: bold; font-family: monospace;
        line-height: 1; margin-top: 0.3mm;
    }

        .header { border-bottom: 1px solid #111; padding-bottom: 0.8mm; margin-bottom: 1mm; }
    .header .store-name { font-size: 10.5pt; font-weight: bold; line-height: 1.1; }
    .header .store-contact { font-size: 6pt; color: #444; line-height: 1.1; margin-top: 0.4mm; }
    .header .courier-line { clear: both; margin-top: 0.8mm; }
    table.courier-table { border-collapse: collapse; }
    table.courier-table td { padding: 0; vertical-align: middle; white-space: nowrap; }
    table.courier-table td.badge-cell { padding-right: 1.5mm; }
    .header .courier-badge {
        font-size: 6pt; font-weight: bold; text-transform: uppercase;
        border: 1px solid #111; padding: 0.3mm 1mm;
    }
    .header .courier-ref { font-size: 6.5pt; font-weight: bold; font-family: monospace; }

    /* Floated QR: text wraps around it, and lines below it use the full width */
    .qr-cell { float: right; width: {{ $size === '3x3' ? '16mm' : '13mm' }}; margin-left: 1mm; text-align: center; }
    .qr-cell img { width: 100%; height: auto; }

    .section { margin-bottom: 0.8mm; }
    .section-label { font-size: 5.5pt; text-transform: uppercase; color: #555; font-weight: bold; }
    .customer-name { font-size: {{ $size === '3x3' ? '10pt' : '8.5pt' }}; font-weight: bold; line-height: 1.1; }
    .customer-phone { font-size: {{ $size === '3x3' ? '9pt' : '8pt' }}; font-weight: bold; font-family: monospace; line-height: 1.1; }
        .customer-address { font-size: 6.6pt; line-height: 1.25; height: 8.8mm; overflow: hidden; margin-top: 0.2mm; }

        .cod-box {
        border: 1px solid #111; padding: 0.5mm; text-align: center; margin: 0 0 0.8mm 0;
    }
    .cod-box .cod-label { font-size: 5.5pt; text-transform: uppercase; font-weight: bold; }
    .cod-box .cod-amount { font-size: {{ $size === '3x3' ? '12pt' : '10pt' }}; font-weight: bold; line-height: 1.1; }

    table.meta { width: 100%; border-collapse: collapse; margin-top: 0.3mm; }
    table.meta td { font-size: 6.2pt; padding: 0.1mm 0; vertical-align: top; line-height: 1.05; }
    table.meta td.k { color: #555; width: 16mm; }
    table.meta td.v { font-weight: bold; }

    .footer {
        border-top: 1px dashed #999; margin-top: 0.3mm; padding-top: 0.4mm;
        font-size: 5.5pt; color: #555; text-align: center;
    }
</style>
</head>
<body>

@foreach ($orders as $order)
    @php
        $address    = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
        $address    = \Illuminate\Support\Str::limit($address, $size === '3x3' ? 140 : 100);
        $shopAddr   = \Illuminate\Support\Str::limit((string) $shop['address'], $size === '3x3' ? 100 : 85);
        $itemCount  = $order->items->sum('quantity');
        $courierRef = $courierRefs[$order->id] ?? null;

        // Label inner width is 50.8mm - 5mm margins (2x3) or 76.2mm - 5mm (3x3).
        $consignmentId  = trim((string) $order->consignment_id);
        $innerW         = ($size === '3x3' ? 76.2 : 50.8) - 5;
        $bcSize         = $consignmentId !== ''
            ? round(min(0.8, ($innerW - 1) / (((strlen($consignmentId) + 3) * 11 + 22) * 0.381)), 2)
            : 1;
        $bcHeightFactor = round(4.5 / (10 * $bcSize), 2);
    @endphp
    <div class="label">
        <div class="header">
            <div class="qr-cell">
                <img src="{{ $qrCodes[$order->id] }}" alt="QR">
            </div>

            <div class="store-name">{{ $shop['name'] }}</div>
            <div class="store-contact">
                @if ($shop['phone']) <div>{{ $shop['phone'] }}</div> @endif
                @if ($shopAddr) <div>{{ $shopAddr }}</div> @endif
            </div>

            <div style="clear: both;"></div>

            @if ($order->courier)
                <div class="courier-line">
                    <table class="courier-table">
                        <tr>
                            <td class="badge-cell"><span class="courier-badge">{{ $order->courier }}</span></td>
                            @if ($courierRef)
                                <td class="courier-ref">{{ $courierRef }}</td>
                            @endif
                        </tr>
                    </table>
                </div>
            @endif
        </div>

        <div class="section">
            <div class="section-label">Deliver To</div>
            <div class="customer-name">{{ $order->customer_name }}</div>
            <div class="customer-phone">{{ $order->customer_phone ?: '—' }}</div>
            <div class="customer-address">{{ $address ?: 'No address on file' }}</div>
        </div>

        @if ($order->payment_method === 'cod')
            <div class="cod-box">
                <div class="cod-label">Cash on Delivery</div>
                <div class="cod-amount">৳{{ number_format($order->total, 2) }}</div>
            </div>
        @endif

        <table class="meta">
            <tr>
                <td class="k">Order No.</td>
                <td class="v">{{ $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</td>
            </tr>
            @if ($order->tracking_number)
                <tr>
                    <td class="k">Tracking No.</td>
                    <td class="v">{{ $order->tracking_number }}</td>
                </tr>
            @endif
            <tr>
                <td class="k">Items</td>
                <td class="v">{{ $itemCount }} pcs · {{ number_format($order->calculateParcelWeightGrams() / 1000, 2) }} kg</td>
            </tr>
        </table>

        @if ($consignmentId !== '')
            <div class="barcode-box">
                <barcode code="{{ $consignmentId }}" type="C128B" size="{{ $bcSize }}" height="{{ $bcHeightFactor }}" text="0" />
                <div class="consignment-text">{{ $consignmentId }}</div>
            </div>
        @endif

        <div class="footer">{{ $order->created_at->format('d M Y') }} — Scan QR to track</div>
    </div>
    @if(! $loop->last)
        <pagebreak />
    @endif
@endforeach

</body>
</html>

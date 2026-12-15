<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
@php
    $is3x3   = $size === '3x3';
    $pad     = 2.5;                       // inner margin of each label (same as the single label)
    $innerW  = round($labelW - 2 * $pad, 2);
    $innerH  = round($labelH - 2 * $pad, 2);
    $footerH  = 5;                        // footer block, pinned to the bottom of every label
    $barcodeH = 11;                       // consignment barcode block, sits just above the footer
    $qrSize  = $is3x3 ? 19 : 16;
@endphp
<style>
    * { margin: 0; padding: 0; }
    body { font-family: notosansbengali, sans-serif; font-size: 7pt; color: #111; }

    /* Every label is placed with absolute coordinates: fixed size, clipped, never moves. */
    .lbl { position: absolute; overflow: hidden; }

    /* ---- Same design as the single thermal label ---- */
    .header { border-bottom: 1px solid #111; padding-bottom: 0.8mm; margin-bottom: 1mm; }
    table.head { width: 100%; border-collapse: collapse; }
    table.head td { padding: 0; vertical-align: top; }
    table.head td.qr { width: {{ $qrSize + 1 }}mm; text-align: right; }
    .header .store-name { font-size: 10.5pt; font-weight: bold; line-height: 1.1; }
    .header .store-contact { font-size: 6pt; color: #444; line-height: 1.1; margin-top: 0.4mm; }
    .header .courier-line { margin-top: 0.8mm; }
    table.courier-table { border-collapse: collapse; }
    table.courier-table td { padding: 0; vertical-align: middle; white-space: nowrap; }
    table.courier-table td.badge-cell { padding-right: 1.5mm; }
    .header .courier-badge {
        font-size: 6pt; font-weight: bold; text-transform: uppercase;
        border: 1px solid #111; padding: 0.3mm 1mm;
    }
    .header .courier-ref { font-size: 6.5pt; font-weight: bold; font-family: monospace; }

    .section { margin-bottom: 0.8mm; }
    .section-label { font-size: 5.5pt; text-transform: uppercase; color: #555; font-weight: bold; }
    .customer-name { font-size: {{ $is3x3 ? '10pt' : '8.5pt' }}; font-weight: bold; line-height: 1.1; }
    .customer-phone { font-size: {{ $is3x3 ? '9pt' : '8pt' }}; font-weight: bold; font-family: monospace; line-height: 1.1; }
    .customer-address { font-size: 6.6pt; line-height: 1.25; height: 8.8mm; overflow: hidden; margin-top: 0.2mm; }

    .cod-box { border: 1px solid #111; padding: 0.5mm; text-align: center; margin: 0 0 0.8mm 0; }
    .cod-box .cod-label { font-size: 5.5pt; text-transform: uppercase; font-weight: bold; }
    .cod-box .cod-amount { font-size: {{ $is3x3 ? '12pt' : '10pt' }}; font-weight: bold; line-height: 1.1; }

    table.meta { width: 100%; border-collapse: collapse; margin-top: 0.3mm; }
    table.meta td { font-size: 6.2pt; padding: 0.1mm 0; vertical-align: top; line-height: 1.05; }
    table.meta td.k { color: #555; width: 16mm; }
    table.meta td.v { font-weight: bold; }

    .body { overflow: hidden; }

    /* mPDF's default <barcode> padding (1.5mm) would break the size maths below */
    barcode { padding: 0; margin: 0; }

    .barcode-box { overflow: hidden; text-align: center; padding-top: 0.6mm; }
    .barcode-box .consignment-text {
        font-size: {{ $is3x3 ? '10pt' : '9pt' }}; font-weight: bold; font-family: monospace;
        line-height: 1; margin-top: 0.3mm;
    }

    .footer {
        height: {{ $footerH - 0.9 }}mm;
        border-top: 1px dashed #999; padding-top: 0.6mm;
        font-size: 5.5pt; color: #555; text-align: center; overflow: hidden;
    }
</style>
</head>
<body>

@foreach ($pageOrders as $i => $order)
    @php
        $row  = intdiv($i, $cols);
        $col  = $i % $cols;
        $left = round($offsetX + $col * $labelW + $pad, 2);
        $top  = round($offsetY + $row * $labelH + $pad, 2);

        $address    = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
        $address    = \Illuminate\Support\Str::limit($address, $is3x3 ? 140 : 100);
        $shopAddr   = \Illuminate\Support\Str::limit((string) $shop['address'], $is3x3 ? 100 : 85);
        $custName   = \Illuminate\Support\Str::limit((string) $order->customer_name, $is3x3 ? 40 : 34);
        $itemCount  = $order->items->sum('quantity');
        $courierRef = $courierRefs[$order->id] ?? null;

        // Consignment barcode (Code 128). Width is fitted to the label: each Code 128
        // symbol is 11 modules (+ start/stop + quiet zones) and one module is 0.381mm at size 1.
        $consignmentId  = trim((string) $order->consignment_id);
        $hasBarcode     = $consignmentId !== '';
        $bodyH          = round($innerH - $footerH - ($hasBarcode ? $barcodeH : 0), 2);
        $bcSize         = $hasBarcode
            ? round(min(0.8, ($innerW - 1) / (((strlen($consignmentId) + 3) * 11 + 22) * 0.381)), 2)
            : 1;
        $bcHeightFactor = round(5.5 / (10 * $bcSize), 2); // bars ≈ 5.5mm tall whatever the size
    @endphp

    <div class="lbl" style="left: {{ $left }}mm; top: {{ $top }}mm; width: {{ $innerW }}mm; height: {{ $innerH }}mm;">

        {{-- Body: fixed height + clipped, so the footer below always sits at the bottom --}}
        <div class="body" style="height: {{ $bodyH }}mm;">
            <div class="header">
                <table class="head">
                    <tr>
                        <td>
                            <div class="store-name">{{ $shop['name'] }}</div>
                            <div class="store-contact">
                                @if ($shop['phone']) <div>{{ $shop['phone'] }}</div> @endif
                                @if ($shopAddr) <div>{{ $shopAddr }}</div> @endif
                            </div>
                        </td>
                        <td class="qr">
                            <img src="{{ $qrCodes[$order->id] }}" alt="QR"
                                 style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm;">
                        </td>
                    </tr>
                </table>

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
                <div class="customer-name">{{ $custName }}</div>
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
        </div>

        @if ($hasBarcode)
            <div class="barcode-box" style="height: {{ $barcodeH }}mm;">
                <barcode code="{{ $consignmentId }}" type="C128B" size="{{ $bcSize }}" height="{{ $bcHeightFactor }}" text="0" />
                <div class="consignment-text">{{ $consignmentId }}</div>
            </div>
        @endif

        <div class="footer">{{ $order->created_at->format('d M Y') }} — Scan QR to track</div>
    </div>
@endforeach

</body>
</html>

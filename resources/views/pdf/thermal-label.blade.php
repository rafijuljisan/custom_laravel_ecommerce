<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: notosansbengali, sans-serif; font-size: 7pt; color: #111; }

    .label {
        width: 100%;
        padding: 1mm;
    }

    .header { border-bottom: 1px solid #111; padding-bottom: 1mm; margin-bottom: 1mm; }
    .header .store-name { font-size: 9.5pt; font-weight: bold; line-height: 1.1; }
    .header .store-contact { font-size: 6pt; color: #444; line-height: 1.1; margin-top: 0.5mm; }
    .header .courier-badge {
        display: inline-block; font-size: 6pt; font-weight: bold; text-transform: uppercase;
        border: 1px solid #111; padding: 0.5mm 1mm; margin-top: 0.5mm;
    }

    .body-row { display: block; }
    .qr-cell { float: right; width: {{ $size === '3x3' ? '22mm' : '15.5mm' }}; text-align: center; }
    .qr-cell img { width: 100%; height: auto; }

    .info-cell { overflow: hidden; }

    .section { margin-bottom: 1mm; }
    .section-label { font-size: 5.5pt; text-transform: uppercase; color: #555; font-weight: bold; }
    .customer-name { font-size: {{ $size === '3x3' ? '10pt' : '8.5pt' }}; font-weight: bold; }
    .customer-phone { font-size: {{ $size === '3x3' ? '9pt' : '8pt' }}; font-weight: bold; font-family: monospace; }
    .customer-address { font-size: 6.5pt; line-height: 1.15; }

    .cod-box {
        border: 1px solid #111; padding: 1mm; text-align: center; margin: 1mm 0; clear: both;
    }
    .cod-box .cod-label { font-size: 5.5pt; text-transform: uppercase; font-weight: bold; }
    .cod-box .cod-amount { font-size: {{ $size === '3x3' ? '13pt' : '10.5pt' }}; font-weight: bold; }

    table.meta { width: 100%; border-collapse: collapse; margin-top: 0.5mm; clear: both; }
    table.meta td { font-size: 6pt; padding: 0.2mm 0; vertical-align: top; }
    table.meta td.k { color: #555; width: 18mm; }
    table.meta td.v { font-weight: bold; }

    .footer {
        border-top: 1px dashed #999; margin-top: 1mm; padding-top: 1mm;
        font-size: 5.5pt; color: #555; text-align: center;
    }
</style>
</head>
<body>

@foreach ($orders as $order)
    @php
        $address = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
        $itemCount = $order->items->sum('quantity');
    @endphp
    <div class="label">
        <div class="header">
            <div class="qr-cell">
                <img src="{{ $qrCodes[$order->id] }}" alt="QR">
            </div>
            <div class="info-cell">
                <div class="store-name">{{ $shop['name'] }}</div>
                <div class="store-contact">
                    @if ($shop['phone']) {{ $shop['phone'] }} @endif
                    @if ($shop['address']) <br>{{ $shop['address'] }} @endif
                </div>
                @if ($order->courier)
                    <span class="courier-badge">{{ $order->courier }}</span>
                @endif
            </div>
        </div>

        <div class="section" style="clear: both;">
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
            @if ($order->consignment_id)
                <tr>
                    <td class="k">Consignment</td>
                    <td class="v">{{ $order->consignment_id }}</td>
                </tr>
            @endif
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

        <div class="footer">{{ $order->created_at->format('d M Y') }} — Scan QR to track</div>
    </div>
    @if(! $loop->last)
        <pagebreak />
    @endif
@endforeach

</body>
</html>

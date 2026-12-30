<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
@php
    $pad    = 2.5;
    $innerW = round($labelW - 2 * $pad, 2);
    $innerH = round($labelH - 2 * $pad, 2);
    $bodyH  = $innerH;
@endphp
<style>
    * { margin: 0; padding: 0; }
    body { font-family: notosansbengali, sans-serif; font-size: 7pt; color: #111; }

    .lbl { position: absolute; overflow: hidden; }
    .body { overflow: hidden; }

    .header { border-bottom: 1px solid #111; padding-bottom: 0.8mm; margin-bottom: 0.8mm; }
    .store-name { font-size: 10.5pt; font-weight: bold; line-height: 1.1; }
    .store-contact { font-size: 6pt; color: #444; line-height: 1.1; margin-top: 0.4mm; }
    .courier-line { margin-top: 0.8mm; }
    .courier-badge { font-size: 6pt; font-weight: bold; text-transform: uppercase; border: 1px solid #111; padding: 0.3mm 1mm; }
    .courier-ref { font-size: 6.5pt; font-weight: bold; font-family: monospace; }

    .section-label { font-size: 5.5pt; text-transform: uppercase; color: #555; font-weight: bold; }

    table.write { width: 100%; border-collapse: collapse; }
    table.write td { height: 7mm; padding: 0; vertical-align: bottom; font-size: 7pt; }
    table.write td.k { color: #555; }
    table.write td.line { border-bottom: 0.2mm solid #555; }

    table.consignment { width: 100%; border-collapse: collapse; margin-top: 4mm; border: 0.7mm solid #000; }
    table.consignment td { text-align: center; }
    table.consignment td.title { padding: 1.5mm 1mm 0; font-size: 9pt; font-weight: bold; text-transform: uppercase; }
    table.consignment td.space { height: 12mm; }
</style>
</head>
<body>

@for ($i = 0; $i < $count; $i++)
    @php
        $left = round($offsetX + ($i % $cols) * $labelW + $pad, 2);
        $top  = round($offsetY + intdiv($i, $cols) * $labelH + $pad, 2);
    @endphp

    <div class="lbl" style="left: {{ $left }}mm; top: {{ $top }}mm; width: {{ $innerW }}mm; height: {{ $innerH }}mm;">
        <div class="body" style="height: {{ $bodyH }}mm;">
            <div class="header">
                <div class="store-name">{{ $shop['name'] }}</div>
                <div class="store-contact">
                    @if ($shop['phone']) <div>{{ $shop['phone'] }}</div> @endif
                    @if ($shop['address']) <div>{{ \Illuminate\Support\Str::limit($shop['address'], 85) }}</div> @endif
                </div>
                <div class="courier-line">
                    <span class="courier-badge">{{ $courier }}</span>
                    @if ($courierRef) <span class="courier-ref">&nbsp;{{ $courierRef }}</span> @endif
                </div>
            </div>

            <div class="section-label">Deliver To</div>
            <table class="write">
                <tr><td class="k" width="22%" style="white-space: nowrap;">Name</td><td class="line">&nbsp;</td></tr>
                <tr><td class="k" width="22%" style="white-space: nowrap;">Mobile</td><td class="line">&nbsp;</td></tr>
            </table>

            <table class="consignment">
                <tr><td class="title">Consignment ID</td></tr>
                <tr><td class="space">&nbsp;</td></tr>
            </table>
        </div>
    </div>
@endfor

</body>
</html>

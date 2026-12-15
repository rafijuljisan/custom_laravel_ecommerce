<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class InvoiceController extends Controller
{
    /**
     * Font config shared by every mPDF instance in this controller.
     *
     * dejavusans (the previous default) has no Bengali glyphs at all, so
     * Bangla text AND the ৳ taka sign (which sits inside the Bengali
     * Unicode block, U+09F3) both rendered as blank boxes. Noto Sans
     * Bengali covers Bengali script and also includes standard Latin/
     * punctuation, so one font now handles English + Bangla + ৳ together.
     *
     * Requires NotoSansBengali-Regular.ttf and NotoSansBengali-Bold.ttf in
     * resources/fonts/notosansbengali/ (download from
     * https://fonts.google.com/noto/specimen/Noto+Sans+Bengali).
     */
    private function pdfFontConfig(): array
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs      = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData          = $defaultFontConfig['fontdata'];

        $banglaFontDir = resource_path('fonts/notosansbengali');

        // Fallback to defaults if the Bengali font files haven't been downloaded yet
        if (!file_exists($banglaFontDir . '/NotoSansBengali-Regular.ttf')) {
            return [
                'fontDir' => $fontDirs,
                'fontdata' => $fontData,
            ];
        }

        return [
            'fontDir' => array_merge($fontDirs, [$banglaFontDir]),
            'fontdata' => array_merge($fontData, [
                'notosansbengali' => [
                    'R'      => 'NotoSansBengali-Regular.ttf',
                    'B'      => 'NotoSansBengali-Bold.ttf',
                    // Enable OpenType shaping so Bengali vowel signs (ে ো ৈ),
                    // conjuncts (ঙ্গ, ট্ট) and nukta letters (ড় ঢ় য়) render correctly.
                    'useOTL' => 0xFF,
                ],
            ]),
        ];
    }

    /**
     * Determines which font to use based on physical file availability.
     */
    private function getDefaultFont(): string
    {
        $font = resource_path('fonts/notosansbengali/NotoSansBengali-Regular.ttf');

        if (file_exists($font)) {
            return 'notosansbengali';
        }

        // Bengali text and the ৳ sign cannot render with DejaVu, so make the
        // fallback visible in the log instead of failing silently.
        \Illuminate\Support\Facades\Log::warning('Bengali PDF font missing: ' . $font);

        return 'dejavusans'; // mPDF standard default
    }

    /**
     * mPDF's OpenType parser (enabled by 'useOTL') triggers harmless PHP 8
     * warnings such as "Undefined array key" inside its own source files.
     * Laravel converts every warning into an ErrorException, which aborts the
     * PDF. This ignores warnings raised from mPDF's own files only; anything
     * else is passed to the previous (Laravel) handler unchanged.
     */
    private function ignoreMpdfParserWarnings(): void
    {
        $previous = null;

        $previous = set_error_handler(
            function (int $severity, string $message, string $file, int $line) use (&$previous): bool {
                if (str_contains(str_replace('\\', '/', $file), '/mpdf/mpdf/src/')) {
                    return true; // swallow
                }

                return $previous !== null
                    ? (bool) $previous($severity, $message, $file, $line)
                    : false;
            }
        );
    }

    /**
     * Download order invoice as PDF.
     * Route: GET /orders/{order}/invoice
     * Name: orders.invoice
     */
    public function download(Order $order): Response
    {
        $this->ignoreMpdfParserWarnings();
        // ── Authorisation ─────────────────────────────────────────────────────
        // Allow the order owner OR any admin to download.
        if (
            auth()->id() !== $order->user_id &&
            !auth()->user()?->is_admin
        ) {
            abort(403);
        }

        // ── Eager-load everything the blade needs ─────────────────────────────
        $order->loadMissing([
            'items.product.images',
            'user',
        ]);

        // ── Render blade → HTML string ─────────────────────────────────────────
        $html = view('pdf.invoice', compact('order'))->render();

        // ── Configure mPDF ────────────────────────────────────────────────────
        $mpdf = new Mpdf(array_merge([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'margin_top'        => 10,
            'margin_bottom'     => 10,
            'margin_left'       => 12,
            'margin_right'      => 12,
            'default_font_size' => 10,
            'default_font'      => $this->getDefaultFont(),
        ], $this->pdfFontConfig()));

        $mpdf->SetTitle("Invoice #{$order->invoice_number}");
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        // Native mPDF watermark. This replaces the old CSS-based
        // position:fixed + rgba() watermark, which mPDF does not render with
        // real transparency (it showed up as a solid red block). mPDF's
        // watermark engine handles alpha/rotation correctly at the PDF level.
        if (!in_array($order->payment_status ?? '', ['paid', 'completed'])) {
            $mpdf->SetWatermarkText('UNPAID');
            $mpdf->showWatermarkText   = true;
            $mpdf->watermark_font      = $this->getDefaultFont();
            $mpdf->watermarkTextAlpha  = 0.08;
            $mpdf->watermarkAngle      = 45;
        }

        $mpdf->WriteHTML($html);

        $filename = 'invoice-' . $order->invoice_number . '.pdf';

        // Output as download (use 'I' instead of 'D' to inline/preview in browser)
        return response(
            $mpdf->Output($filename, 'S'),   // 'S' = return as string
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    /**
     * Print thermal shipping labels for one or more orders.
     * Route: GET /admin/orders/thermal-labels?ids=1,2,3
     * Name: admin.orders.thermal-labels
     *
     * Admin-only (already enforced by the 'is_admin' middleware on the route
     * group), so no extra per-order ownership check is needed here — unlike
     * download() above, which customers also use for their own invoice.
     */
    /**
     * Maps the admin's chosen label size to an mPDF page format in mm.
     * Inches -> mm: 1in = 25.4mm.
     */
    private function labelFormat(string $size): array
    {
        return match ($size) {
            '3x3'   => [76.2, 76.2],
            default => [50.8, 76.2], // '2x3'
        };
    }

    /**
     * QR code as an inline SVG data URI (bacon/bacon-qr-code — already a
     * project dependency, no mpdf/qrcode package needed).
     */
    private function qrCodeDataUri(string $text): string
    {
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240, 0),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
        );

        $svg = (new \BaconQrCode\Writer($renderer))->writeString($text);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Courier-specific account reference printed on the label:
     *  - Steadfast => Merchant ID (Settings)
     *  - Carrybee  => Store ID (the order's own store if it has one, else the default store)
     */
    private function courierRef(Order $order): ?string
    {
        $courier = strtolower((string) $order->courier);

        if (str_contains($courier, 'steadfast')) {
            $id = trim((string) \App\Models\Setting::get('steadfast_merchant_id', ''));

            return $id !== '' ? 'Merchant: ' . $id : null;
        }

        if (str_contains($courier, 'carrybee')) {
            $id = trim((string) (data_get($order, 'carrybee_store_id')
                ?: \App\Models\Setting::get('carrybee_store_id', '')));

            return $id !== '' ? 'Store: ' . $id : null;
        }

        return null;
    }

    public function thermalLabels(Request $request): Response
    {
        $this->ignoreMpdfParserWarnings();
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            abort(404, 'No orders selected.');
        }

        $orders = Order::with(['items', 'shippingZone'])
            ->whereIn('id', $ids)
            ->get();

        if ($orders->isEmpty()) {
            abort(404, 'Orders not found.');
        }

        // Dynamic shop contact block (Settings page), one QR per order.
        $shop = [
            'name'    => \App\Models\Setting::get('store_name', config('app.name')),
            'phone'   => \App\Models\Setting::get('store_phone', ''),
            'address' => \App\Models\Setting::get('store_address', ''),
        ];

        $qrCodes     = [];
        $courierRefs = [];
        foreach ($orders as $order) {
            $qrCodes[$order->id] = $this->qrCodeDataUri(
                route('orders.track', $order->order_number ?? $order->id)
            );
            $courierRefs[$order->id] = $this->courierRef($order);
        }

        $size   = in_array($request->query('size'), ['2x3', '3x3'], true) ? $request->query('size') : '2x3';
        $format = $this->labelFormat($size);

        $html = view('pdf.thermal-label', compact('orders', 'shop', 'qrCodes', 'courierRefs', 'size'))->render();

        $mpdf = new Mpdf(array_merge([
            'mode'              => 'utf-8',
            'format'            => $format,
            'margin_top'        => 1.5,
            'margin_bottom'     => 1.5,
            'margin_left'       => 2.5,
            'margin_right'      => 2.5,
            'default_font_size' => 7.5,
            'default_font'      => $this->getDefaultFont(),
        ], $this->pdfFontConfig()));

        // Safety net: one order = one page. If a label is ever too tall, the
        // overflow is clipped instead of creating an extra blank page.
        // Labels are separated by the explicit <pagebreak /> in the view.
        $mpdf->autoPageBreak = false;

        $mpdf->SetTitle('Shipping Labels');
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        $mpdf->WriteHTML($html);

        $filename = 'thermal-labels-' . now()->format('Y-m-d-His') . '.pdf';

        // 'S' returns the PDF as a string so it can be sent as a normal Laravel response.
        // The web admin still opens it inline in a new tab; the mobile API reuses this method.
        return response(
            $mpdf->Output($filename, 'S'),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]
        );
    }

    /**
     * Shared data for the A4 sheet: orders (kept in the admin's selection
     * order), shop block, one QR per order and the courier reference.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: array, 2: array, 3: array}
     */
    private function labelData(Request $request): array
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->take(300)
            ->values();

        if ($ids->isEmpty()) {
            abort(404, 'No orders selected.');
        }

        $orders = Order::with(['items', 'shippingZone'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn ($order) => $ids->search($order->id))
            ->values();

        if ($orders->isEmpty()) {
            abort(404, 'Orders not found.');
        }

        $shop = [
            'name'    => \App\Models\Setting::get('store_name', config('app.name')),
            'phone'   => \App\Models\Setting::get('store_phone', ''),
            'address' => \App\Models\Setting::get('store_address', ''),
        ];

        $qrCodes     = [];
        $courierRefs = [];

        foreach ($orders as $order) {
            $qrCodes[$order->id] = $this->qrCodeDataUri(
                route('orders.track', $order->order_number ?? $order->id)
            );
            $courierRefs[$order->id] = $this->courierRef($order);
        }

        return [$orders, $shop, $qrCodes, $courierRefs];
    }

        /**
     * Print the selected orders' labels packed on A4 sheets (grid layout,
     * dashed cut guides). The single-label thermal print is unchanged.
     * Route: GET /admin/orders/thermal-labels-a4?ids=1,2,3&size=2x3
     * Name: admin.orders.thermal-labels-a4
     */
    public function thermalLabelsA4(Request $request): Response
    {
        $this->ignoreMpdfParserWarnings();

        [$orders, $shop, $qrCodes, $courierRefs] = $this->labelData($request);

        $size = in_array($request->query('size'), ['2x3', '3x3'], true) ? $request->query('size') : '2x3';

        // Same real label size as the single thermal label (no scaling).
        [$labelW, $labelH] = $this->labelFormat($size);

        // Grid geometry. Labels are placed with absolute coordinates, so the
        // page margins are 0 and the grid is centred horizontally.
        $sideMargin = 3; // mm minimum left/right (printer safe area)
        $offsetY    = 8; // mm from the top of the page
        $cols       = max(1, (int) floor((210 - 2 * $sideMargin) / $labelW));
        $rows       = max(1, (int) floor((297 - 2 * $offsetY) / $labelH));
        $offsetX    = round((210 - $cols * $labelW) / 2, 2);
        $pages      = $orders->chunk($cols * $rows);

        $mpdf = new Mpdf(array_merge([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'margin_top'        => 0,
            'margin_bottom'     => 0,
            'margin_left'       => 0,
            'margin_right'      => 0,
            'margin_header'     => 0,
            'margin_footer'     => 0,
            'default_font_size' => 7.5,
            'default_font'      => $this->getDefaultFont(),
        ], $this->pdfFontConfig()));

        $mpdf->SetTitle('Shipping Labels (A4)');
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        foreach ($pages as $pageIndex => $pageOrders) {
            if ($pageIndex > 0) {
                $mpdf->AddPage();
            }

            $html = view('pdf.thermal-label-a4', [
                'pageOrders' => $pageOrders->values(),
                'shop'       => $shop,
                'qrCodes'    => $qrCodes,
                'courierRefs' => $courierRefs,
                'size'       => $size,
                'cols'       => $cols,
                'labelW'     => $labelW,
                'labelH'     => $labelH,
                'offsetX'    => $offsetX,
                'offsetY'    => $offsetY,
            ])->render();

            $mpdf->WriteHTML($html);

            $this->drawCutGuides($mpdf, $pageOrders->count(), $cols, $labelW, $labelH, $offsetX, $offsetY);
        }

        $filename = 'labels-a4-' . now()->format('Y-m-d-His') . '.pdf';

        return response(
            $mpdf->Output($filename, 'S'),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]
        );
    }

    /**
     * Draws the dashed cut guides natively (real PDF lines, not CSS borders),
     * one line per shared edge, only around slots that actually hold a label.
     */
    private function drawCutGuides(Mpdf $mpdf, int $count, int $cols, float $w, float $h, float $x0, float $y0): void
    {
        $rowsUsed = (int) ceil($count / $cols);
        $rowCount = [];

        for ($r = 0; $r < $rowsUsed; $r++) {
            $rowCount[$r] = min($cols, $count - $r * $cols);
        }

        $mpdf->SetLineWidth(0.25);
        $mpdf->SetDrawColor(120, 120, 120);
        $mpdf->SetDash(1.6, 1.2);

        // Horizontal lines: a line spans every column that has a label above or below it.
        for ($r = 0; $r <= $rowsUsed; $r++) {
            $span = max($rowCount[$r - 1] ?? 0, $rowCount[$r] ?? 0);
            $y    = $y0 + $r * $h;

            $mpdf->Line($x0, $y, $x0 + $span * $w, $y);
        }

        // Vertical lines: a line spans every row that has a label to its left or right.
        for ($c = 0; $c <= $cols; $c++) {
            $need     = max($c, 1);
            $rowsSpan = 0;

            foreach ($rowCount as $n) {
                if ($n >= $need) {
                    $rowsSpan++;
                }
            }

            if ($rowsSpan === 0) {
                continue;
            }

            $x = $x0 + $c * $w;

            $mpdf->Line($x, $y0, $x, $y0 + $rowsSpan * $h);
        }

        $mpdf->SetDash(); // reset to solid
    }
}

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
     * Download order invoice as PDF.
     * Route: GET /orders/{order}/invoice
     * Name: orders.invoice
     */
    public function download(Order $order): Response
    {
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
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs      = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData          = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'margin_top'        => 10,
            'margin_bottom'     => 10,
            'margin_left'       => 12,
            'margin_right'      => 12,
            'default_font_size' => 10,
            'default_font'      => 'dejavusans',  // UTF-8, covers ৳ taka sign
            'fontDir'           => array_merge($fontDirs, []),
            'fontdata'          => $fontData,
        ]);

        $mpdf->SetTitle("Invoice #{$order->invoice_number}");
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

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

    public function thermalLabels(Request $request): Response
    {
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

        $qrCodes = [];
        foreach ($orders as $order) {
            $qrCodes[$order->id] = $this->qrCodeDataUri(
                route('orders.track', $order->order_number ?? $order->id)
            );
        }

        $size   = in_array($request->query('size'), ['2x3', '3x3'], true) ? $request->query('size') : '2x3';
        $format = $this->labelFormat($size);

        $html = view('pdf.thermal-label', compact('orders', 'shop', 'qrCodes', 'size'))->render();

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs      = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData          = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => $format,
            'margin_top'        => 2.5,
            'margin_bottom'     => 2.5,
            'margin_left'       => 2.5,
            'margin_right'      => 2.5,
            'default_font_size' => 7.5,
            'default_font'      => 'dejavusans', // UTF-8, covers ৳ taka sign
            'fontDir'           => array_merge($fontDirs, []),
            'fontdata'          => $fontData,
        ]);

        $mpdf->SetTitle('Shipping Labels');
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        $mpdf->WriteHTML($html);

        $filename = 'thermal-labels-' . now()->format('Y-m-d-His') . '.pdf';

        // 'I' = inline in browser, since this opens in a new tab to print
        return response(
            $mpdf->Output($filename, 'I'),
            200,
            ['Content-Type' => 'application/pdf']
        );
    }
}

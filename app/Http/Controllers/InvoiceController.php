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
}

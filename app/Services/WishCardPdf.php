<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponCardBackground;
use App\Support\WishCard;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class WishCardPdf
{
    private Mpdf $mpdf;

    /** @param array<int, array{name: ?string, code: string, starts_at?: mixed, expires_at?: mixed}> $cards */
    public function render(Coupon $coupon, array $cards, array $options): string
    {
        $this->ignoreMpdfWarnings();

        $w      = $options['w'];
        $h      = $options['h'];
        $single = $options['layout'] === 'single';

        $this->mpdf = $this->makeMpdf($single ? [$w, $h] : 'A4');
        $this->mpdf->autoPageBreak = false;
        $this->mpdf->AddPage(); // drawing before a page exists is silently lost

        $cols = $single ? 1 : max(1, (int) floor(210.01 / $w));
        $rows = $single ? 1 : max(1, (int) floor(297.01 / $h));
        $x0   = $single ? 0 : (210 - $cols * $w) / 2;
        $y0   = $single ? 0 : (297 - $rows * $h) / 2;

        $background = $this->backgroundFile($options);

        foreach (array_values($cards) as $i => $card) {
            $slot = $i % ($cols * $rows);

            if ($i > 0 && $slot === 0) {
                $this->mpdf->AddPage();
            }

            $x = $x0 + ($slot % $cols) * $w;
            $y = $y0 + intdiv($slot, $cols) * $h;

            $this->drawCard($coupon, $card, $options, $background, $x, $y);

            if (! $single) {
                $this->mpdf->SetDrawColor(150, 150, 150);
                $this->mpdf->SetLineWidth(0.15);
                $this->mpdf->SetDash(1.5, 1);
                $this->mpdf->Rect($x, $y, $w, $h, 'D');
                $this->mpdf->SetDash();
            }
        }

        return $this->mpdf->Output('wish-cards.pdf', 'S');
    }

    private function drawCard(Coupon $coupon, array $card, array $o, string $background, float $x, float $y): void
    {
        $w = $o['w'];
        $h = $o['h'];
        if (! empty($card['expires_at'])) {
            $coupon = clone $coupon;
            $coupon->starts_at  = $card['starts_at'];
            $coupon->expires_at = $card['expires_at'];
        }

        $t = WishCard::texts($coupon, $card['name'], $card['code'], $o['bn']);

        $accent = $o['mode'] === 'bw' ? '#111111' : WishCard::THEMES[$o['theme']][3];
        $ink    = $o['style'] === 'light' ? '#ffffff' : '#111827';
        $scale  = min($w, $h) / 55;
        $ts     = $scale * WishCard::TEXT_SIZES[$o['text']][1]; // text only, not the layout

        $this->mpdf->Image($background, $x, $y, $w, $h, '', '', true, false);

        $inset = 2.5 * $scale;

        if ($o['style'] === 'panel') {
            $this->mpdf->SetAlpha(0.82);
            $this->fill('#ffffff');
            $this->mpdf->RoundedRect($x + $inset, $y + $inset, $w - 2 * $inset, $h - 2 * $inset, 2.5 * $scale, 'F');
            $this->mpdf->SetAlpha(1);
        }

        $pad = $inset + 2 * $scale;
        $ix  = $x + $pad;
        $iy  = $y + $pad;
        $iw  = $w - 2 * $pad;
        $ih  = $h - 2 * $pad;

        // Zones are fractions of the inner area: [left, top, width, height].
        $zones = $w >= $h
            ? [
                'store'    => [0, 0, .66, .13],
                'headline' => [0, .14, .66, .18],
                'message'  => [0, .33, .66, .37],
                'code'     => [0, .71, .66, .18],
                'footer'   => [0, .90, .66, .10],
                'badge'    => [.69, 0, .31, .46],
                'qr'       => [.69, .52, .31, .48],
            ]
            : [
                'store'    => [0, 0, 1, .07],
                'headline' => [0, .08, 1, .09],
                'badge'    => [.12, .18, .76, .19],
                'message'  => [0, .39, 1, .22],
                'code'     => [.04, .62, .92, .10],
                'qr'       => [0, .735, 1, .175],
                'footer'   => [0, .92, 1, .08],
            ];

        $box = fn (string $key) => [
            $ix + $zones[$key][0] * $iw, $iy + $zones[$key][1] * $ih,
            $zones[$key][2] * $iw, $zones[$key][3] * $ih,
        ];

        $align = $w >= $h ? 'left' : 'center';
        $color = $o['style'] === 'light' ? '#ffffff' : $accent;

        $this->text($t['store'], $box('store'), 8 * $ts, $color, $align, true);
        $this->text($t['headline'], $box('headline'), 9.5 * $ts, $ink, $align, true);
        $this->text($t['message'], $box('message'), 6.5 * $ts, $ink, $align);
        $this->text($t['footer'], $box('footer'), 4.8 * $ts, $ink, $align);

        $this->drawBadge($t, $box('badge'), $accent, $o['mode'] === 'bw', $scale);

        [$cx, $cy, $cw, $ch] = $box('code');
        [$r, $g, $b] = $this->rgb($color);
        $this->mpdf->SetDrawColor($r, $g, $b);
        $this->mpdf->SetLineWidth(0.3);
        $this->mpdf->SetDash(1.2, 0.8);
        $this->mpdf->RoundedRect($cx, $cy, $cw, $ch, 1.5 * $scale, 'D');
        $this->mpdf->SetDash();
        $this->text($t['code_label'], [$cx, $cy + $ch * .04, $cw, $ch * .34], 4.5 * $ts, $ink, 'center');
        $this->text($t['code'], [$cx, $cy + $ch * .38, $cw, $ch * .60], 9 * $ts, $color, 'center', true);

        [$qx, $qy, $qw, $qh] = $box('qr');
        $side = min($qw, $qh);
        $qx  += ($qw - $side) / 2;
        $qy  += ($qh - $side) / 2;
        $this->fill('#ffffff');
        $this->mpdf->RoundedRect($qx, $qy, $side, $side, 1, 'F');
        $this->mpdf->Image($this->qrFile($card['code']), $qx + .6, $qy + .6, $side - 1.2, $side - 1.2, 'svg');
    }

    /** Gradient badge with a double gold frame; white and grey in black & white mode. */
    private function drawBadge(array $t, array $box, string $accent, bool $bw, float $scale): void
    {
        [$x, $y, $w, $h] = $box;
        $trim = $bw ? '#ffffff' : '#fcd971';

        $this->mpdf->SetAlpha(0.22);
        $this->fill('#000000');
        $this->mpdf->RoundedRect($x + .7 * $scale, $y + .9 * $scale, $w, $h, 3 * $scale, 'F');
        $this->mpdf->SetAlpha(1);

        $this->mpdf->Image($this->badgeFile($w, $h, $accent, $trim, $scale), $x, $y, $w, $h, 'svg');

        $big   = min(21 * $scale, $h * 1.15);
        $small = min(9 * $scale, $h * .45);

        $this->text($t['discount'], [$x, $y + $h * .12, $w, $h * .50], $big, '#ffffff', 'center', true);
        $this->text($t['badge_label'], [$x, $y + $h * .68, $w, $h * .24], $small, $trim, 'center', true);
    }

    private function badgeFile(float $w, float $h, string $accent, string $trim, float $scale): string
    {
        $sw   = (int) round($w * 10);
        $sh   = (int) round($h * 10);
        $u    = $scale * 10; // 1 mm on a visiting card
        $dark = '#' . implode('', array_map(fn ($c) => sprintf('%02x', (int) ($c * .5)), $this->rgb($accent)));
        $line = (int) round($sh * .64);
        $mid  = (int) round($sw / 2);

        $frame = fn (float $inset, float $stroke) => '<rect x="' . ($inset * $u) . '" y="' . ($inset * $u)
            . '" width="' . ($sw - 2 * $inset * $u) . '" height="' . ($sh - 2 * $inset * $u)
            . '" rx="' . ((3 - $inset) * $u) . '" fill="none" stroke="' . $trim . '" stroke-width="' . ($stroke * $u) . '"/>';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $sw . '" height="' . $sh . '" viewBox="0 0 ' . $sw . ' ' . $sh . '">'
            . '<defs><linearGradient id="b" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' . $sw . '" y2="' . $sh . '">'
            . '<stop offset="0" stop-color="' . $accent . '"/><stop offset="1" stop-color="' . $dark . '"/></linearGradient></defs>'
            . '<rect x="0" y="0" width="' . $sw . '" height="' . $sh . '" rx="' . (3 * $u) . '" fill="url(#b)"/>'
            . $frame(.8, .35)
            . $frame(1.5, .12)
            . '<rect x="' . ($sw * .18) . '" y="' . $line . '" width="' . ($sw * .25) . '" height="' . (.18 * $u) . '" fill="' . $trim . '"/>'
            . '<rect x="' . ($sw * .57) . '" y="' . $line . '" width="' . ($sw * .25) . '" height="' . (.18 * $u) . '" fill="' . $trim . '"/>'
            . '<circle cx="' . $mid . '" cy="' . ($line + .09 * $u) . '" r="' . (.6 * $u) . '" fill="' . $trim . '"/>'
            . '</svg>';

        $path = $this->cachePath('badge-' . md5($svg) . '.svg');
        File::put($path, $svg);

        return $path;
    }

    /** Text in a fixed box; 'auto' shrinks long text so it never spills out. */
    private function text(string $text, array $box, float $size, string $color, string $align, bool $bold = false): void
    {
        if (trim($text) === '') {
            return;
        }

        $style = sprintf(
            'font-family:%s;font-size:%.2Fpt;line-height:1.2;color:%s;text-align:%s;font-weight:%s;',
            $this->font(),
            $size,
            $color,
            $align,
            $bold ? 'bold' : 'normal'
        );

        $this->mpdf->WriteFixedPosHTML('<div style="' . $style . '">' . nl2br(e($text)) . '</div>', $box[0], $box[1], $box[2], $box[3], 'auto');
    }

    private function fill(string $hex): void
    {
        $this->mpdf->SetFillColor(...$this->rgb($hex));
    }

    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    private function cachePath(string $name): string
    {
        $dir = storage_path('app/wish-card-cache');
        File::ensureDirectoryExists($dir);

        return $dir . '/' . $name;
    }

    private function qrFile(string $code): string
    {
        $path = $this->cachePath('qr-' . md5(url('/') . $code) . '.svg');

        if (! File::exists($path)) {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240, 0),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );

            File::put($path, (new \BaconQrCode\Writer($renderer))->writeString(route('coupons.claim', ['code' => $code])));
        }

        return $path;
    }

    /** Uploaded background (cover-cropped) or a generated gradient design. */
    private function backgroundFile(array $o): string
    {
        $upload = $o['background'] ? CouponCardBackground::find($o['background']) : null;

        if ($upload && Storage::disk('public')->exists($upload->path)) {
            return $this->croppedImage(Storage::disk('public')->path($upload->path), $o);
        }

        [, $from, $to] = WishCard::THEMES[$o['theme']];

        if ($o['mode'] === 'bw') {
            [$from, $to] = ['#000000', '#8a8a8a'];
        }

        $w = (int) round($o['w'] * 10);
        $h = (int) round($o['h'] * 10);
        $r = (int) round(min($w, $h) * .45);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
            . '<defs><linearGradient id="g" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' . $w . '" y2="' . $h . '">'
            . '<stop offset="0" stop-color="' . $from . '"/><stop offset="1" stop-color="' . $to . '"/></linearGradient></defs>'
            . '<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="url(#g)"/>'
            . '<circle cx="' . $w . '" cy="0" r="' . $r . '" fill="#ffffff" fill-opacity="0.14"/>'
            . '<circle cx="0" cy="' . $h . '" r="' . $r . '" fill="#ffffff" fill-opacity="0.10"/>'
            . '</svg>';

        $path = $this->cachePath('bg-' . md5($svg) . '.svg');
        File::put($path, $svg);

        return $path;
    }

    private function croppedImage(string $source, array $o): string
    {
        $path = $this->cachePath('img-' . md5($source . filemtime($source) . $o['w'] . 'x' . $o['h'] . $o['mode']) . '.jpg');

        if (File::exists($path)) {
            return $path;
        }

        $image = imagecreatefromstring(File::get($source));

        if ($image === false) {
            abort(422, 'The selected background image could not be read.');
        }

        $sw    = imagesx($image);
        $sh    = imagesy($image);
        $ratio = $o['w'] / $o['h'];
        $cw    = (int) min($sw, round($sh * $ratio));
        $ch    = (int) min($sh, round($sw / $ratio));
        $tw    = (int) min(1600, round($o['w'] * 11.8)); // about 300 dpi
        $th    = (int) round($tw / $ratio);

        $canvas = imagecreatetruecolor($tw, $th);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $tw, $th, $cw, $ch);

        if ($o['mode'] === 'bw') {
            imagefilter($canvas, IMG_FILTER_GRAYSCALE);
        }

        imagejpeg($canvas, $path, 90);
        imagedestroy($canvas);
        imagedestroy($image);

        return $path;
    }

    /** Font key => file name prefix, in order of preference. */
    private const FONTS = [
        'notoserifbengali' => 'NotoSerifBengaliPdf', // built by scripts/make-pdf-fonts.py
        'notosansbengali'  => 'NotoSansBengali',
    ];

    private function font(): string
    {
        foreach (self::FONTS as $key => $file) {
            if (file_exists(resource_path("fonts/{$key}/{$file}-Regular.ttf"))) {
                return $key;
            }
        }

        return 'dejavusans';
    }

    private function makeMpdf(array|string $format): Mpdf
    {
        $font   = $this->font();
        $config = [
            'mode'          => 'utf-8',
            'format'        => $format,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'default_font'  => $font,
        ];

        if (isset(self::FONTS[$font])) {
            $file = self::FONTS[$font];

            $config['fontDir'] = array_merge(
                (new ConfigVariables())->getDefaults()['fontDir'],
                [resource_path("fonts/{$font}")]
            );
            $config['fontdata'] = (new FontVariables())->getDefaults()['fontdata'] + [
                $font => [
                    'R'      => "{$file}-Regular.ttf",
                    'B'      => "{$file}-Bold.ttf",
                    'useOTL' => 0xFF,
                ],
            ];
        }

        return new Mpdf($config);
    }

    /** mPDF's OpenType parser raises harmless PHP 8 warnings; ignore only those. */
    private function ignoreMpdfWarnings(): void
    {
        $previous = null;

        $previous = set_error_handler(
            function (int $severity, string $message, string $file, int $line) use (&$previous): bool {
                if (str_contains(str_replace('\\', '/', $file), '/mpdf/mpdf/src/')) {
                    return true;
                }

                return $previous !== null ? (bool) $previous($severity, $message, $file, $line) : false;
            }
        );
    }
}

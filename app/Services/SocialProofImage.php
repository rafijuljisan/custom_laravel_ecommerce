<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Serves social proof screenshots with an automatic watermark.
 * Watermark options come from Admin → Settings → Appearance.
 * Output is cached on the local disk and cleared whenever settings are saved.
 */
class SocialProofImage
{
    public const CACHE_DIR = 'proof-cache';

    public static function enabled(): bool
    {
        return (bool) (int) Setting::get('proof_watermark_enabled', '1');
    }

    /** Custom text, or the store name when left blank. */
    public static function text(): string
    {
        $text = trim((string) Setting::get('proof_watermark_text', ''));

        return $text !== '' ? $text : trim((string) Setting::get('store_name', ''));
    }

    public static function style(): string
    {
        $style = (string) Setting::get('proof_watermark_style', 'tiled');

        return in_array($style, ['tiled', 'center', 'corner'], true) ? $style : 'tiled';
    }

    public static function opacity(): int
    {
        return max(5, min(80, (int) Setting::get('proof_watermark_opacity', 28)));
    }

    /** Changes whenever any watermark setting changes, so browsers refetch the image. */
    public static function signature(): string
    {
        return substr(md5(implode('|', [
            (int) self::enabled(),
            self::text(),
            self::style(),
            self::opacity(),
        ])), 0, 8);
    }

    public static function url(Media $media): string
    {
        return route('social-proof.image', ['media' => $media->id, 'v' => self::signature()]);
    }

    /**
     * @return array{0: string, 1: string}|null  [absolute file path, mime type]
     */
    public static function resolve(Media $media): ?array
    {
        $source = $media->hasGeneratedConversion('proof') ? $media->getPath('proof') : $media->getPath();

        if (! is_file($source)) {
            return null;
        }

        $text = self::text();

        // Watermark off, nothing to print, or GD missing: serve the plain file.
        if (! self::enabled() || $text === '' || ! function_exists('imagecreatefromstring')) {
            return [$source, self::mimeFor($source)];
        }

        $ext   = function_exists('imagewebp') ? 'webp' : 'jpg';
        $local = Storage::disk('local');
        $rel   = self::CACHE_DIR . '/' . $media->id . '-' . self::signature() . '.' . $ext;
        $path  = $local->path($rel);

        if (is_file($path)) {
            return [$path, self::mimeFor($path)];
        }

        $img = @imagecreatefromstring((string) file_get_contents($source));
        if (! $img) {
            return [$source, self::mimeFor($source)];
        }

        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        self::stamp($img, imagesx($img), imagesy($img), $text, self::style(), self::opacity());

        $local->makeDirectory(self::CACHE_DIR);

        $ok = $ext === 'webp' ? imagewebp($img, $path, 85) : imagejpeg($img, $path, 88);

        if (! $ok) {
            return [$source, self::mimeFor($source)];
        }

        return [$path, self::mimeFor($path)];
    }

    // ── Drawing ───────────────────────────────────────────────────────────────

    private static function stamp($img, int $w, int $h, string $text, string $style, int $opacity): void
    {
        $font  = self::fontPath();
        $alpha = (int) round(127 * (1 - $opacity / 100)); // GD: 0 = opaque, 127 = transparent
        $dark  = imagecolorallocatealpha($img, 20, 20, 20, $alpha);
        $light = imagecolorallocatealpha($img, 255, 255, 255, min(127, $alpha + 10));

        // Dark text with a 1px light shadow stays readable on white and dark screenshots.
        $put = function (int $x, int $y, float $angle, float $size) use ($img, $font, $text, $dark, $light) {
            if ($font) {
                imagettftext($img, $size, $angle, $x + 1, $y + 1, $light, $font, $text);
                imagettftext($img, $size, $angle, $x, $y, $dark, $font, $text);
            } else {
                imagestring($img, 5, $x, $y, $text, $dark);
            }
        };

        $measure = function (float $size) use ($font, $text): array {
            if (! $font) {
                return [strlen($text) * 9, 15];
            }
            $b = imagettfbbox($size, 0, $font, $text);

            return [abs($b[2] - $b[0]), abs($b[1] - $b[7])];
        };

        if ($style === 'corner') {
            $size = max(12, $w * 0.04);
            [$tw] = $measure($size);
            $put((int) ($w - $tw - 14), (int) ($h - 14), 0, $size);

            return;
        }

        if ($style === 'center') {
            $size = max(16, $w * 0.07);
            [$tw] = $measure($size);
            if ($tw > $w * 0.8) {
                $size *= ($w * 0.8) / $tw;
                [$tw] = $measure($size);
            }
            $put((int) (($w - $tw * 0.906) / 2), (int) (($h + $tw * 0.423) / 2), 25, $size);

            return;
        }

        // tiled (default): staggered diagonal pattern across the whole image
        $size   = max(12, $w * 0.035);
        [$tw]   = $measure($size);
        $stepX  = $tw + $size * 2.5;
        $stepY  = $size * 6;

        for ($y = $h + (int) ($tw * 0.5), $row = 0; $y > -$stepY; $y -= $stepY, $row++) {
            $offset = $row % 2 ? $stepX / 2 : 0;
            for ($x = -$tw * 0.5 + $offset - $stepX; $x < $w; $x += $stepX) {
                $put((int) $x, (int) $y, 30, $size);
            }
        }
    }

    /** First TrueType font found, or null (then GD's built-in font is used, unrotated). */
    private static function fontPath(): ?string
    {
        if (! function_exists('imagettftext')) {
            return null;
        }

        foreach ([
            resource_path('fonts/watermark.ttf'), // optional: drop a Latin font here
            resource_path('fonts/notosansbengali/NotoSansBengali-Bold.ttf'),
            resource_path('fonts/notosansbengali/NotoSansBengali-Regular.ttf'),
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => 'image/webp',
        };
    }
}

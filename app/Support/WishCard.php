<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class WishCard
{
    /** key => [label, width mm, height mm] */
    public const SIZES = [
        'visiting' => ['Visiting card (90×55 mm)', 90, 55],
        '3x2'      => ['3″ × 2″', 76.2, 50.8],
        '2x3'      => ['2″ × 3″', 50.8, 76.2],
        '4x6'      => ['4″ × 6″', 101.6, 152.4],
        'a6'       => ['A6 (105×148 mm)', 105, 148],
        'custom'   => ['Custom size', 90, 55],
    ];

    /** key => [label, gradient start, gradient end, accent] */
    public const THEMES = [
        'royal'   => ['Royal Purple', '#1e1b4b', '#9333ea', '#6d28d9'],
        'sunset'  => ['Sunset Rose', '#9f1239', '#f59e0b', '#e11d48'],
        'emerald' => ['Emerald', '#064e3b', '#34d399', '#047857'],
        'ocean'   => ['Ocean Blue', '#0c4a6e', '#22d3ee', '#0369a1'],
        'gold'    => ['Black Gold', '#0f0f10', '#57534e', '#a16207'],
    ];

    public const STYLES = [
        'panel' => 'White panel, dark text',
        'dark'  => 'Dark text on background',
        'light' => 'White text on background',
    ];

    /** key => [label, multiplier] */
    public const TEXT_SIZES = [
        'normal' => ['Normal text', 1.0],
        'large'  => ['Large text', 1.3],
        'xlarge' => ['Extra large text', 1.5],
    ];

    public const PERIODS = [
        '15d'    => '15 days',
        '1m'     => '1 month',
        '2m'     => '2 months',
        'custom' => 'Custom dates',
    ];

    /** Insertable card text fields: group => [placeholder => button label]. */
    public const PLACEHOLDERS = [
        'Customer & store' => [
            '{customer_name}' => 'Customer name',
            '{store_name}'    => 'Store name',
        ],
        'Discount' => [
            '{discount}'  => 'Discount',
            '{code}'      => 'Coupon code',
            '{min_spend}' => 'Minimum spend',
            '{products}'  => 'Products',
        ],
        'Dates' => [
            '{start_date}' => 'Start date',
            '{end_date}'   => 'End date',
            '{period}'     => 'Period',
            '{today}'      => 'Issue date',
        ],
    ];

    /** Used instead of the default-style message when a coupon has no end date. */
    public const OPEN_MESSAGE = 'আমাদের পেইজে কেনাকাটার জন্য ধন্যবাদ। পুনরায় অর্ডার করলে {products} এর উপর {discount} ডিস্কাউন্ট।';

    public const DEFAULT_TEXTS = [
        'headline'    => 'ধন্যবাদ, {customer_name}!',
        'message'     => 'আমাদের পেইজে কেনাকাটার জন্য ধন্যবাদ। {start_date} থেকে {period} এর মধ্যে ({end_date} পর্যন্ত) অর্ডার করলে {products} এর উপর {discount} ডিস্কাউন্ট।',
        'footer'      => 'ইস্যু: {today} · অর্ডারের সময় কোডটি ব্যবহার করুন।',
        'badge_label' => 'ছাড়',
        'code_label'  => 'কুপন কোড',
    ];

    /** Sanitises raw query/form values into safe print options. */
    public static function options(array $input): array
    {
        $size = array_key_exists($input['size'] ?? '', self::SIZES) ? $input['size'] : 'visiting';
        [, $w, $h] = self::SIZES[$size];

        if ($size === 'custom') {
            $w = min(200, max(45, (float) ($input['w'] ?? 90)));
            $h = min(280, max(45, (float) ($input['h'] ?? 55)));
        }

        return [
            'w'          => (float) $w,
            'h'          => (float) $h,
            'layout'     => ($input['layout'] ?? '') === 'single' ? 'single' : 'a4',
            'mode'       => ($input['mode'] ?? '') === 'bw' ? 'bw' : 'color',
            'theme'      => array_key_exists($input['theme'] ?? '', self::THEMES) ? $input['theme'] : 'royal',
            'style'      => array_key_exists($input['style'] ?? '', self::STYLES) ? $input['style'] : 'panel',
            'background' => (int) ($input['bg'] ?? 0),
            'bn'         => (bool) ($input['bn'] ?? true),
            'text'       => array_key_exists($input['text'] ?? '', self::TEXT_SIZES) ? $input['text'] : 'large',
        ];
    }

    public static function periodEnd(CarbonInterface $start, string $period): CarbonInterface
    {
        return match ($period) {
            '15d' => $start->copy()->addDays(15),
            '1m'  => $start->copy()->addMonthNoOverflow(),
            '2m'  => $start->copy()->addMonthsNoOverflow(2),
        };
    }

    /** "১৫ দিন", "১ মাস" ... worked out from the two dates. */
    public static function periodLabel(CarbonInterface $start, CarbonInterface $end, bool $bn): string
    {
        for ($months = 1; $months <= 12; $months++) {
            if ($start->copy()->addMonthsNoOverflow($months)->isSameDay($end)) {
                return self::digits((string) $months, $bn) . ' মাস';
            }
        }

        $days = max(1, (int) abs($start->diffInDays($end)));

        return self::digits((string) $days, $bn) . ' দিন';
    }

    public static function digits(string $value, bool $bangla): string
    {
        return $bangla
            ? str_replace(range(0, 9), ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], $value)
            : $value;
    }

    /** All card strings with placeholders filled in. */
    public static function texts(Coupon $coupon, ?string $customer, string $code, bool $bn): array
    {
        $date = fn ($value, string $fallback) => $value
            ? self::digits($value->copy()->locale($bn ? 'bn' : 'en')->translatedFormat('j F Y'), $bn)
            : $fallback;

        $number   = fn (float $n) => self::digits(rtrim(rtrim(number_format($n, 2), '0'), '.'), $bn);
        $discount = $coupon->type === 'percent' ? $number($coupon->value) . '%' : '৳' . $number($coupon->value);

        $products = 'যে কোনো প্রোডাক্ট';

        if ($coupon->scope === 'products') {
            $names    = $coupon->products->pluck('name');
            $products = $names->take(2)->map(fn ($n) => Str::limit($n, 30))->implode(', ')
                . ($names->count() > 2 ? ' ও অন্যান্য নির্বাচিত প্রোডাক্ট' : '');
        }

        $start = $coupon->starts_at ?? today();
        $end   = $coupon->expires_at;

        $replace = [
            '{today}'         => $date(today(), ''),
            '{period}'        => $end ? self::periodLabel($start, $end, $bn) : '',
            '{customer_name}' => $customer ?: 'প্রিয় গ্রাহক',
            '{store_name}'    => (string) Setting::get('store_name', config('app.name')),
            '{discount}'      => $discount,
            '{start_date}'    => $date($coupon->starts_at, 'আজ'),
            '{end_date}'      => $date($coupon->expires_at, 'পরবর্তী ঘোষণা'),
            '{code}'          => $code,
            '{min_spend}'     => '৳' . $number((float) $coupon->min_spend),
            '{products}'      => $products,
        ];

        $texts = array_merge(self::DEFAULT_TEXTS, $coupon->card_texts ?? []);

        if (! $end && str_contains($texts['message'], '{period}')) {
            $texts['message'] = self::OPEN_MESSAGE;
        }

        return array_map(fn ($text) => strtr((string) $text, $replace), $texts)
            + ['store' => $replace['{store_name}'], 'discount' => $discount, 'code' => $code];
    }
}

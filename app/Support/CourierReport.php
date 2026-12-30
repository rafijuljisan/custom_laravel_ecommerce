<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Merges every courier source into one report (display only).
 * Used by the order table, the order page and the fraud checker.
 */
class CourierReport
{
    public const GOOD_FROM   = 80;
    public const MEDIUM_FROM = 50;

    /** Cancel share (%) from which cancellations are highlighted. */
    public const HIGH_CANCEL_FROM = 40;

    public const FRAUD_WARNING = 'এই কাস্টমারের নামে ফ্রড রিপোর্ট আছে, খুবই ঝুঁকিপূর্ণ!';

    private const COURIERS = [
        'steadfast' => ['label' => 'Steadfast', 'logo' => 'steadfast.png', 'always' => true],
        'pathao'    => ['label' => 'Pathao',    'logo' => 'pathao.png',    'always' => true],
        'carrybee'  => ['label' => 'Carrybee',  'logo' => 'carrybee.png',  'always' => true],
        'redx'      => ['label' => 'RedX',      'logo' => 'redx.png',      'always' => false],
        'paperfly'  => ['label' => 'Paperfly',  'logo' => null,            'always' => false],
    ];

    public static function forOrder(Order $order): array
    {
        return self::build(
            is_array($order->fraud_data) ? $order->fraud_data : [],
            is_array($order->steadfast_check_data) ? $order->steadfast_check_data : [],
            $order->pathao_rating,
            [
                'steadfast' => $order->steadfast_check_error,
                'pathao'    => $order->pathao_check_error,
            ]
        );
    }

    /**
     * @return array{rows: array, total: int, success: int, cancel: int, rate: ?int, level: string, basis: ?string, has_errors: bool}
     */
    public static function build(array $fraud, array $steadfast = [], ?string $pathaoRating = null, array $errors = []): array
    {
        $rows = [];

        foreach (self::COURIERS as $key => $meta) {
            $row = match (true) {
                $key === 'steadfast' => self::steadfastRow($fraud, $steadfast, $errors['steadfast'] ?? null),
                in_array($key, $fraud['no_history'] ?? [], true) => self::emptyRow('new'),
                default => self::countRow($key, $fraud[$key] ?? null),
            };

            if ($key === 'pathao') {
                $row = self::addPathaoRating($row, $pathaoRating, $errors['pathao'] ?? null);
            }

            if (! $meta['always'] && $row['state'] !== 'counts') {
                continue;
            }

            $rows[$key] = ['label' => $meta['label'], 'logo' => $meta['logo']] + $row + self::highlights($row['rate']);
        }

        $counted = collect($rows)->where('state', 'counts');
        $success = (int) $counted->sum('success');
        $cancel  = (int) $counted->sum('cancel');
        $total   = $success + $cancel;

        $rate  = null;
        $basis = null;

        if ($total > 0) {
            $rate  = (int) round($success / $total * 100);
            $basis = 'counts';
        } elseif (($rows['steadfast']['state'] ?? null) === 'ratio') {
            $rate  = (int) round($rows['steadfast']['rate']);
            $basis = 'ratio';
        }

        $hasErrors = collect($rows)->contains('failed', true);

        $answered = collect($rows)->contains('state', 'new')
            || (isset($fraud['aggregate']) && ! $hasErrors);

        $fraudReports = (int) collect($rows)->sum('fraud_reports');

        $level = match (true) {
            $fraudReports > 0            => 'risky',
            $rate === null               => $answered && ! $hasErrors ? 'new' : 'unchecked',
            $rate >= self::GOOD_FROM     => 'good',
            $rate >= self::MEDIUM_FROM   => 'medium',
            default                      => 'risky',
        };

        return [
            'rows'       => $rows,
            'total'      => $total,
            'success'    => $success,
            'cancel'     => $cancel,
            'rate'       => $rate,
            'level'      => $level,
            'basis'      => $basis,
            'has_errors' => $hasErrors,
            'fraud_reports' => $fraudReports,
            'fraud_warning' => $fraudReports > 0 ? self::FRAUD_WARNING : null,
        ] + self::highlights($rate);
    }

    /** @return array{high_success: bool, high_cancel: bool} */
    private static function highlights(int|float|null $rate): array
    {
        $rate = $rate === null ? null : round($rate, 1);

        return [
            'high_success' => $rate !== null && $rate >= self::GOOD_FROM,
            'high_cancel'  => $rate !== null && (100 - $rate) >= self::HIGH_CANCEL_FROM,
        ];
    }

    /** Short per-courier lines for tooltips. */
    public static function lines(array $report): array
    {
        return collect($report['rows'])
            ->map(fn (array $row) => $row['label'] . ': ' . match ($row['state']) {
                'counts' => "{$row['success']}/{$row['total']} delivered",
                'ratio'  => round($row['rate']) . '% delivered',
                'rating' => $row['rating'],
                'new'    => 'new customer',
                'error'  => 'check failed',
                default  => 'no data',
            })
            ->values()
            ->all();
    }

    public static function message(string $level): string
    {
        return match ($level) {
            'good'   => 'ভালো কাস্টমার। ক্যাশ অন ডেলিভারিতে পার্সেল পাঠানো যাবে।',
            'medium' => 'মাঝারি ঝুঁকি। পাঠানোর আগে ফোনে কনফার্ম করুন।',
            'risky'  => 'ঝুঁকিপূর্ণ কাস্টমার। অগ্রিম পেমেন্ট নিয়ে পাঠানো ভালো।',
            'new'    => 'নতুন কাস্টমার। কোনো ডেলিভারি হিস্টোরি নেই।',
            default  => 'কোনো তথ্য পাওয়া যায়নি। আবার চেক করুন।',
        };
    }

    /** Short overall status for list views. */
    public static function badgeLabel(array $report): string
    {
        $label = match ($report['level']) {
            'good'   => 'Good',
            'medium' => 'Medium',
            'risky'  => 'Risky',
            'new'    => 'New customer',
            default  => 'Not checked',
        };

        if ($report['basis'] === 'counts') {
            return "{$label} · {$report['success']}/{$report['total']}";
        }

        if ($report['basis'] === 'ratio') {
            return "{$label} · {$report['rate']}%";
        }

        $rating = $report['rows']['pathao']['rating'] ?? null;

        return in_array($report['level'], ['new', 'unchecked'], true) && $rating && $rating !== 'New Customer'
            ? "Pathao: {$rating}"
            : $label;
    }

    /** JSON shape used by the mobile app. */
    public static function toApi(array $report): array
    {
        return [
            'rows' => collect($report['rows'])->map(fn (array $row, string $key) => [
                'key'      => $key,
                'label'    => $row['label'],
                'logo_url' => $row['logo'] ? asset($row['logo']) : null,
                'state'    => $row['state'],
                'total'    => $row['total'],
                'success'  => $row['success'],
                'cancel'   => $row['cancel'],
                'rate'     => $row['rate'] === null ? null : round($row['rate'], 1),
                'rating'   => $row['rating'],
                'details'  => array_values($row['details']),
                'alerts'       => array_values($row['alerts']),
                'high_success' => $row['high_success'],
                'high_cancel'  => $row['high_cancel'],
                'pathao_meter' => $row['pathao_meter'],
            ])->values()->all(),
            'fraud_warning' => $report['fraud_warning'],
            'high_success'  => $report['high_success'],
            'high_cancel'   => $report['high_cancel'],
            'total'   => $report['total'],
            'success' => $report['success'],
            'cancel'  => $report['cancel'],
            'rate'    => $report['rate'],
            'level'   => $report['level'],
            'message' => self::message($report['level']),
            'basis'   => $report['basis'],
        ];
    }

    private static function emptyRow(string $state = 'none'): array
    {
        return [
            'state'   => $state,
            'total'   => null,
            'success' => null,
            'cancel'  => null,
            'rate'    => null,
            'rating'  => null,
            'details' => [],
            'failed'  => false,
            'alerts'        => [],
            'fraud_reports' => 0,
            'pathao_meter'  => null,
        ];
    }

    private static function counts(int $success, int $cancel): array
    {
        $total = $success + $cancel;

        return [
            'state'   => 'counts',
            'total'   => $total,
            'success' => $success,
            'cancel'  => $cancel,
            'rate'    => $success / $total * 100,
        ] + self::emptyRow();
    }

    /** Pathao, Carrybee, RedX and Paperfly: success / cancel counts. */
    private static function countRow(string $key, mixed $data): array
    {
        if (! is_array($data)) {
            return self::emptyRow();
        }

        if (isset($data['error']) || ! is_numeric($data['success'] ?? null) || ! is_numeric($data['cancel'] ?? null)) {
            $message = $data['error'] ?? $data['message'] ?? null;
            $row     = self::emptyRow('error');
            $row['failed'] = true;

            $row['details'][] = is_string($message) ? Str::limit($message, 150) : 'Could not read data.';

            return $row;
        }

        $success = (int) $data['success'];
        $cancel  = (int) $data['cancel'];
        $row     = ($success + $cancel) > 0 ? self::counts($success, $cancel) : self::emptyRow('new');

        if ($key === 'carrybee') {
            if ((int) ($data['total_orders'] ?? 0) > $success + $cancel) {
                $row['details'][] = 'All orders including open ones: ' . (int) $data['total_orders'];
            }

            if ((int) ($data['fraud_count'] ?? 0) > 0) {
                $chip = '🚩 Fraud reports: ' . (int) $data['fraud_count'];

                $row['details'][]     = $chip;
                $row['alerts'][]      = $chip;
                $row['fraud_reports'] = (int) $data['fraud_count'];
            }
        }

        return $row;
    }

    private static function steadfastRow(array $fraud, array $saved, ?string $savedError): array
    {
        $sf      = $saved ?: (is_array($fraud['steadfast_score'] ?? null) ? $fraud['steadfast_score'] : []);
        $counted = is_array($fraud['steadfast'] ?? null) ? $fraud['steadfast'] : [];
        $error   = $counted['error'] ?? $savedError;

        if ($sf === []) {
            if (is_numeric($counted['success'] ?? null) && is_numeric($counted['cancel'] ?? null)
                && ($counted['success'] + $counted['cancel']) > 0) {
                return self::counts((int) $counted['success'], (int) $counted['cancel']);
            }

            $row = self::emptyRow($error ? 'error' : 'none');
            $row['failed'] = (bool) $error;

            if ($error) {
                $row['details'][] = Str::limit((string) $error, 150);
            }

            return $row;
        }

        $delivered = $sf['delivered_count'] ?? null;
        $cancelled = $sf['cancelled_count'] ?? null;

        if (($sf['has_history'] ?? true) === false) {
            $row = self::emptyRow('new');
        } elseif ($delivered !== null && $cancelled !== null && ($delivered + $cancelled) > 0) {
            $row = self::counts((int) $delivered, (int) $cancelled);
        } elseif (isset($sf['delivery_ratio'])) {
            $row         = self::emptyRow('ratio');
            $row['rate'] = (float) $sf['delivery_ratio'];
        } else {
            $row = self::emptyRow('new');
        }

        $row['details']       = self::steadfastDetails($sf);
        $row['alerts']        = self::steadfastFraudDetails($sf);
        $row['fraud_reports'] = (int) ($sf['total_reports'] ?? 0);

        $row['failed'] = (bool) $savedError;

        if ($savedError) {
            $row['details'][] = 'Last check failed: ' . Str::limit($savedError, 150);
        }

        return $row;
    }

    private static function steadfastDetails(array $sf): array
    {
        $details = [];

        if (isset($sf['cancellation_ratio'])) {
            $details[] = 'Cancelled: ' . round((float) $sf['cancellation_ratio'], 1) . '%';
        }

        if (isset($sf['return_ratio'])) {
            $details[] = 'Returned: ' . round((float) $sf['return_ratio'], 1) . '%';
        }

        if (! empty($sf['volume_range'])) {
            $details[] = 'Parcel range: ' . $sf['volume_range'];
        }

        if (! empty($sf['volume_band'])) {
            $details[] = 'Volume: ' . Str::headline($sf['volume_band']);
        }

        if (! empty($sf['level'])) {
            $details[] = 'Risk: ' . Str::headline($sf['level'])
                . (isset($sf['score']) ? ' (' . $sf['score'] . ')' : '');
        }

        $details = array_merge($details, self::steadfastFraudDetails($sf));

        foreach ((array) ($sf['reasons'] ?? []) as $reason) {
            if (is_string($reason) && $reason !== '') {
                $details[] = $reason;
            }
        }

        return $details;
    }

    private static function steadfastFraudDetails(array $sf): array
    {
        $details = [];

        if ((int) ($sf['total_reports'] ?? 0) > 0) {
            $details[] = '🚩 Reports filed: ' . (int) $sf['total_reports'];
        }

        if (! empty($sf['doubtful_reports'])) {
            $details[] = 'Some reports are marked doubtful';
        }

        foreach ((array) ($sf['fraud_categories'] ?? []) as $code => $times) {
            if (! is_scalar($times)) {
                continue;
            }

            $details[] = is_string($code) ? Str::headline($code) . ' × ' . $times : (string) $times;
        }

        return $details;
    }

    /** Data for the 4-bar rating box. */
    private static function ratingMeter(string $rating): array
    {
        $value = strtolower($rating);

        [$label, $filled, $tone, $note] = match (true) {
            str_contains($value, 'new') => ['New', 0, 'blue', 'This customer has no delivery history yet.'],
            str_contains($value, 'excellent') => ['Excellent', 4, 'green', 'This customer seems to have a very clean track record.'],
            str_contains($value, 'good') => ['Good', 3, 'lime', 'This customer seems to have a good track record.'],
            str_contains($value, 'moderate'), str_contains($value, 'average') => ['Moderate', 2, 'orange', 'Mixed track record. Confirm by phone before sending.'],
            str_contains($value, 'risk'), str_contains($value, 'bad'), str_contains($value, 'poor') => ['Risky', 1, 'red', 'Poor track record. Take advance payment before sending.'],
            default => [Str::headline($rating), 0, 'gray', 'Unrecognised Pathao rating.'],
        };

        return compact('label', 'filled', 'tone', 'note');
    }

    private static function addPathaoRating(array $row, ?string $rating, ?string $error): array
    {
        if ($rating) {
            $label = Str::headline($rating);

            $row['rating']       = $label;
            $row['pathao_meter'] = self::ratingMeter($rating);

            if (in_array($row['state'], ['none', 'new'], true)) {
                // The rating is the result, so it isn't repeated as a detail chip.
                $row['state'] = $rating === 'new_customer' ? 'new' : 'rating';
            } else {
                $row['details'][] = 'Rating: ' . $label;
            }
        }

        if ($error) {
            $row['failed']    = true;
            $row['details'][] = 'Rating check failed: ' . Str::limit($error, 150);
        }

        return $row;
    }
}

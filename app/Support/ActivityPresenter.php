<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Throwable;

class ActivityPresenter
{
    /** Fields that are never shown in the log. */
    private const HIDDEN_KEYS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'created_at',
        'updated_at',
    ];

    private const MONEY_KEYS = ['subtotal', 'shipping_cost', 'total'];

    private const IP_KEYS = ['ip_address', 'ip'];

    /** Attributes tried, in order, to name the affected record. */
    private const NAME_KEYS = ['order_number', 'name', 'title', 'sku', 'email'];

    public static function event(Activity $activity): string
    {
        return strtoupper($activity->event ?: 'logged');
    }

    public static function subjectType(Activity $activity): ?string
    {
        if (! $activity->subject_type) {
            return null;
        }

        return Str::headline(class_basename($activity->subject_type));
    }

    public static function subjectName(Activity $activity): ?string
    {
        if (! $activity->subject_type) {
            return null;
        }

        $subject = $activity->subject;

        if ($subject) {
            foreach (self::NAME_KEYS as $key) {
                $value = $subject->getAttribute($key);

                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        // Deleted records: fall back to the name saved with the log entry.
        $saved = $activity->properties->get('name');

        return is_string($saved) && $saved !== '' ? $saved : '#' . $activity->subject_id;
    }

    /** Custom description, only when it adds information beyond the event name. */
    public static function note(Activity $activity): ?string
    {
        $description = trim((string) $activity->description);

        if ($description === '' || strcasecmp($description, (string) $activity->event) === 0) {
            return null;
        }

        return $description;
    }

    public static function ip(Activity $activity): ?string
    {
        foreach (self::IP_KEYS as $key) {
            $value = $activity->properties->get($key);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array{old: array, new: array, details: array}
     */
    public static function changes(Activity $activity): array
    {
        $properties = $activity->properties->toArray();

        $new = (array) ($properties['attributes'] ?? []);
        $old = (array) ($properties['old'] ?? []);

        $details = collect($properties)
            ->except(array_merge(['attributes', 'old'], self::IP_KEYS))
            ->all();

        $result = ['old' => [], 'new' => [], 'details' => []];

        if ($new !== [] && $old !== []) {
            $keys = array_keys($new);
            $result['old'] = self::rows($old, $keys);
            $result['new'] = self::rows($new, $keys);
        } elseif ($new !== []) {
            $result['new'] = self::rows($new, array_keys($new));
        } elseif ($old !== []) {
            $result['old'] = self::rows($old, array_keys($old));
        } elseif ($details !== []) {
            $result['details'] = self::rows($details, array_keys($details));
        }

        return $result;
    }

    private static function rows(array $data, array $keys): array
    {
        $rows = [];

        foreach ($keys as $key) {
            if (in_array($key, self::HIDDEN_KEYS, true)) {
                continue;
            }

            $rows[] = [
                'label' => self::label($key),
                'value' => self::format($key, $data[$key] ?? null),
            ];
        }

        return $rows;
    }

    private static function label(string|int $key): string
    {
        return Str::headline(str_replace('.', ' ', (string) $key));
    }

    /** Returns null for empty values so the view can show "None". */
    private static function format(string|int $key, mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            return self::formatArray($value);
        }

        $key = (string) $key;

        if (in_array($key, self::MONEY_KEYS, true) && is_numeric($value)) {
            return '৳' . number_format((float) $value, 2);
        }

        if (Str::endsWith($key, '_at') && is_string($value)) {
            try {
                return Carbon::parse($value)
                    ->timezone(config('app.timezone'))
                    ->format('d M Y, h:i A');
            } catch (Throwable) {
                // Not a valid date, fall through to plain text.
            }
        }

        if (Str::contains($key, 'status') && is_string($value)) {
            return Str::headline($value);
        }

        // Address and cart items are shown in full.
        if (in_array($key, ['address', 'items'], true)) {
            return (string) $value;
        }

        return Str::limit((string) $value, 160);
    }

    private static function formatArray(array $value): string
    {
        $parts = [];

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $text = self::formatArray($item);
            } elseif (is_bool($item)) {
                $text = $item ? 'Yes' : 'No';
            } else {
                $text = (string) ($item ?? 'None');
            }

            $parts[] = array_is_list($value)
                ? $text
                : Str::headline((string) $key) . ': ' . $text;
        }

        return Str::limit(implode(', ', $parts), 160);
    }
}

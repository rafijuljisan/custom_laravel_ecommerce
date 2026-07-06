<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

class ValidBangladeshiPhone implements ValidationRule
{
    /**
     * Validate a Bangladeshi mobile number.
     * Accepts: 01XXXXXXXXX, +8801XXXXXXXXX, 8801XXXXXXXXX
     * where X-block is 11 digits starting with 01[3-9].
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid phone number.');
            return;
        }

        $normalized = preg_replace('/[\s\-\(\)]/', '', $value);

        if (str_starts_with($normalized, '+880')) {
            $normalized = '0' . substr($normalized, 4);
        } elseif (str_starts_with($normalized, '880') && strlen($normalized) === 13) {
            $normalized = '0' . substr($normalized, 3);
        }

        if (! preg_match('/^01[3-9][0-9]{8}$/', $normalized)) {
            $fail('Please enter a valid phone number (e.g. 01XXXXXXXXX).');
        }
    }
}

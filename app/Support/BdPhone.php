<?php

namespace App\Support;

/**
 * Bangladeshi mobile number helper.
 *
 * Couriers (Steadfast, Carrybee...) only accept an 11-digit number that starts
 * with 01 followed by 3-9, for example 01712345678.
 */
class BdPhone
{
    private const BENGALI_DIGITS = [
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ];

    /**
     * Returns the clean 11-digit number (01XXXXXXXXX) or null when the input
     * cannot be turned into a valid Bangladeshi mobile number.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        // Bengali digits -> ASCII, then keep digits only (drops +, spaces, dashes, brackets).
        $digits = preg_replace('/\D+/', '', strtr(trim($phone), self::BENGALI_DIGITS));

        if ($digits === null || $digits === '') {
            return null;
        }

        // 00880... (international dialing prefix)
        if (str_starts_with($digits, '00880')) {
            $digits = substr($digits, 2);
        }

        // 8801712345678 / +8801712345678
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }

        // 1712345678 (leading zero lost, e.g. from a spreadsheet)
        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0' . $digits;
        }

        return preg_match('/^01[3-9][0-9]{8}$/', $digits) === 1 ? $digits : null;
    }

    /** True when the number is valid, or can be auto-corrected into a valid one. */
    public static function isValid(?string $phone): bool
    {
        return self::normalize($phone) !== null;
    }
}

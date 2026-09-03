<?php

namespace App\Services;

use App\Models\FraudList;
use App\Models\Order;

class OrderFraudGuardService
{
    /**
     * Layer 1: Validate the customer name.
     * Returns an error message string, or null if valid.
     */
    public function validateName(string $name): ?string
    {
        $name = trim($name);

        if (mb_strlen($name) < 3) {
            return 'Please enter your full name.';
        }

        if (preg_match('/^[0-9\s]+$/u', $name)) {
            return 'Please enter a valid name.';
        }

        if ($this->isGibberish($name)) {
            return 'Please enter a valid name.';
        }

        return null;
    }

    /**
     * Layer 1: Validate the shipping address.
     * Returns an error message string, or null if valid.
     */
    public function validateAddress(string $address): ?string
    {
        $address = trim($address);

        if (mb_strlen($address) < 8) {
            return 'Please enter a more detailed address (house, road, area).';
        }

        if ($this->isGibberish($address)) {
            return 'Please enter a valid address.';
        }

        return null;
    }

    /**
     * Layer 2: Count orders placed from this IP within the window.
     */
    public function ipOrderCount(string $ip, int $hours): int
    {
        if ($ip === '') {
            return 0;
        }

        return Order::where('ip_address', $ip)
            ->where('created_at', '>=', now()->subHours($hours))
            ->count();
    }

    /**
     * Layer 5: Detect a duplicate order (same phone + address) within the window.
     *
     * @param  int|null  $excludeOrderId  Exclude this order from the match — required
     *                                    when checking AFTER the current order has
     *                                    already been inserted, otherwise every order
     *                                    matches itself and is always flagged.
     */
    public function isDuplicate(string $phone, string $address, int $minutes, ?int $excludeOrderId = null): bool
    {
        if ($phone === '' || $address === '') {
            return false;
        }

        return Order::where('customer_phone', $phone)
            ->where('shipping_address', $address)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->when($excludeOrderId, fn ($q) => $q->where('id', '!=', $excludeOrderId))
            ->exists();
    }

    /**
     * Layer 10: Check blacklist for a phone number.
     */
    public function isBlacklisted(string $phone): bool
    {
        if ($phone === '') {
            return false;
        }

        return FraudList::ofType('phone')
            ->blacklist()
            ->where('value', $this->normalizePhone($phone))
            ->exists();
    }

    /**
     * Layer 10: Check whitelist for a phone number.
     */
    public function isWhitelisted(string $phone): bool
    {
        if ($phone === '') {
            return false;
        }

        return FraudList::ofType('phone')
            ->whitelist()
            ->where('value', $this->normalizePhone($phone))
            ->exists();
    }

    /**
     * Run all non-blocking checks (Layer 2, 5, 10) and return a flag summary.
     * This never throws — a failure here must never block order placement.
     *
     * @param  array{phone: string, address: string, ip: string}  $data
     * @return array{flagged: bool, reasons: array<int, string>, blacklisted: bool, whitelisted: bool}
     */
    public function evaluate(array $data): array
    {
        $phone          = $data['phone']          ?? '';
        $address        = $data['address']        ?? '';
        $ip             = $data['ip']              ?? '';
        $excludeOrderId = $data['exclude_order_id'] ?? null;

        try {
            if ($phone !== '' && $this->isWhitelisted($phone)) {
                return [
                    'flagged'     => false,
                    'reasons'     => [],
                    'blacklisted' => false,
                    'whitelisted' => true,
                ];
            }

            $reasons = [];

            $blacklisted = $phone !== '' && $this->isBlacklisted($phone);
            if ($blacklisted) {
                $reasons[] = 'Phone number is on the blacklist.';
            }

            $ipLimit = (int) config('antifraud.ip_order_limit');
            $ipHours = (int) config('antifraud.ip_order_window_hours');
            $ipCount = $this->ipOrderCount($ip, $ipHours);
            if ($ip !== '' && $ipCount >= $ipLimit) {
                $reasons[] = "Exceeded order limit from this IP ({$ipCount} orders in {$ipHours}h).";
            }

            $dupMinutes = (int) config('antifraud.duplicate_window_minutes');
            if ($this->isDuplicate($phone, $address, $dupMinutes, $excludeOrderId)) {
                $reasons[] = "Duplicate order (same phone & address within {$dupMinutes} minutes).";
            }

            return [
                'flagged'     => count($reasons) > 0,
                'reasons'     => $reasons,
                'blacklisted' => $blacklisted,
                'whitelisted' => false,
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('OrderFraudGuardService::evaluate failed: ' . $e->getMessage());

            return [
                'flagged'     => false,
                'reasons'     => [],
                'blacklisted' => false,
                'whitelisted' => false,
            ];
        }
    }

    // ---------------------------------------------------------------

    /**
     * Heuristic gibberish detector (no external API).
     * Catches: pure digits, repeated single character, and long
     * consonant-only runs in Latin-alphabet text (e.g. "ksdjfkdjf").
     * Non-Latin scripts (e.g. Bangla) are not pattern-checked here,
     * since a reliable rule without an external service isn't feasible.
     */
    private function isGibberish(string $text): bool
    {
        $clean = trim($text);

        if ($clean === '') {
            return true;
        }

        // Same character repeated (aaaaaa, ......, etc.)
        if (preg_match('/^(.)\1{4,}$/u', $clean)) {
            return true;
        }

        // Latin-only text: flag words with 4+ letters and no vowel at all
        if (preg_match('/^[a-zA-Z\s]+$/', $clean)) {
            foreach (preg_split('/\s+/', $clean) as $word) {
                if (strlen($word) >= 4 && ! preg_match('/[aeiouAEIOU]/', $word)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }
}

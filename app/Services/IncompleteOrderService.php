<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Centralized capture/upsert logic for abandoned or in-progress orders,
 * shared by the Checkout & QuickCheckout Livewire components (via
 * HasIncompleteOrderTracking), the landing page controllers and the
 * page-leave beacon.
 *
 * One row is kept per (normalized) phone number. A lead is saved as soon as
 * the phone is a complete valid Bangladeshi mobile number; the name is not
 * required.
 */
class IncompleteOrderService
{
    /**
     * Saves that arrive this soon after an order was placed are stragglers
     * (an in-flight autosave or the page-leave beacon) and must not reopen
     * the recovered row.
     */
    private const RECOVERED_GRACE_MINUTES = 10;

    private const BANGLA_DIGITS = [
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ];

    public function save(
        string $source,
        array $data,
        ?string $failedReason = null,
        ?string $landingSlug = null
    ): ?IncompleteOrder {
        $phone = self::normalizePhone(trim((string) ($data['phone'] ?? '')));

        // The phone is our identity key. Until it is a complete valid mobile
        // number there is nothing worth saving (and nobody to call).
        if (! self::isValidPhone($phone)) {
            return null;
        }

        try {
            try {
                return DB::transaction(
                    fn () => $this->persist($phone, $source, $data, $failedReason, $landingSlug)
                );
            } catch (QueryException $e) {
                // Two saves for a brand-new phone raced; the row exists now.
                return DB::transaction(
                    fn () => $this->persist($phone, $source, $data, $failedReason, $landingSlug)
                );
            }
        } catch (\Throwable $e) {
            // Lead capture must never break checkout.
            Log::warning('Incomplete order capture failed: ' . $e->getMessage());

            return null;
        }
    }

    public function markRecovered(?string $phone): void
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return;
        }

        IncompleteOrder::where('phone', self::normalizePhone($phone))
            ->where('status', '!=', 'recovered')
            ->update(['status' => 'recovered']);
    }

    /**
     * Same acceptance rules as App\Rules\ValidBangladeshiPhone.
     */
    public static function isValidPhone(string $phone): bool
    {
        return (bool) preg_match('/^01[3-9][0-9]{8}$/', self::normalizePhone($phone));
    }

    /**
     * Mirrors Admin\Orders::normalizePhone(), plus Bangla digit conversion,
     * so the same customer is matched across checkout, quick checkout and
     * landing pages.
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', strtr($phone, self::BANGLA_DIGITS));

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        } elseif (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    private function persist(
        string $phone,
        string $source,
        array $data,
        ?string $failedReason,
        ?string $landingSlug
    ): IncompleteOrder {
        $existing = IncompleteOrder::where('phone', $phone)->lockForUpdate()->first();

        $newCycle = false;

        if ($existing && $existing->status === 'recovered') {
            if ($existing->updated_at && $existing->updated_at->gt(now()->subMinutes(self::RECOVERED_GRACE_MINUTES))) {
                return $existing;
            }

            // The customer ordered earlier and is now starting another order.
            $newCycle = true;
        }

        // Data belonging to the CURRENT abandonment cycle. After a completed
        // order the cart, totals and failure reason start from scratch, while
        // contact details are still carried over.
        $cycle = $newCycle ? null : $existing;

        $name = trim((string) ($data['name'] ?? ''));

        $payload = [
            'name'             => $name !== '' ? $name : ($existing?->name ?: 'Unknown'),
            'email'            => self::keep($data['email'] ?? null, $existing?->email),
            'shipping_address' => self::keep($data['address'] ?? null, $existing?->shipping_address),
            'city'             => self::keep($data['city'] ?? null, $existing?->city),
            'postal_code'      => self::keep($data['postal_code'] ?? null, $existing?->postal_code),
            'shipping_zone_id' => self::keep($data['shipping_zone_id'] ?? null, $existing?->shipping_zone_id),
            'cart_snapshot'    => self::keep($data['cart_snapshot'] ?? null, $cycle?->cart_snapshot),
            'subtotal'         => self::keep($data['subtotal'] ?? null, $cycle?->subtotal),
            'shipping_cost'    => self::keep($data['shipping_cost'] ?? null, $cycle?->shipping_cost),
            'total'            => self::keep($data['total'] ?? null, $cycle?->total),
            'source'           => $source,
            'landing_slug'     => $landingSlug ?? $existing?->landing_slug,
            'status'           => 'pending',
            'ip_address'       => request()->ip(),
            // incomplete_orders.user_agent may be varchar(255); in-app browsers (e.g. Facebook) can exceed it.
            'user_agent'       => ($ua = request()->userAgent()) ? mb_substr($ua, 0, 255) : null,
            // Meta attribution: captured now because the customer's cookies/referer
            // are gone by the time an admin confirms the order by phone.
            // A later save without the cookie never overwrites an existing value.
            'fbc'              => request()->cookie('_fbc') ?: $existing?->fbc,
            'fbp'              => request()->cookie('_fbp') ?: $existing?->fbp,
            'ttclid'           => request()->cookie('ttclid') ?: $existing?->ttclid,
            'ttp'              => request()->cookie('_ttp') ?: $existing?->ttp,
            'landing_url'      => ($ref = request()->headers->get('referer'))
                                    ? mb_substr($ref, 0, 500)
                                    : $existing?->landing_url,
            'last_activity_at' => now(),
            // Only a real failure overwrites a previously recorded reason.
            'failed_reason'    => $failedReason ?? $cycle?->failed_reason,
            // Counts real placement attempts, not routine autosaves.
            'attempts'         => $cycle
                ? max(1, (int) $cycle->attempts) + ($failedReason !== null ? 1 : 0)
                : 1,
        ];

        // Marketing attribution. A later autosave that only sees "direct" never erases a real source.
        $attribution = TrafficSource::fromRequest(request());

        if ($cycle && $cycle->traffic_source && $attribution['traffic_source'] === 'direct') {
            $attribution = $cycle->only(TrafficSource::COLUMNS);
        }

        $payload = array_merge($payload, $attribution);

        // Staff edited this cart: customer autosaves must not replace it.
        if ($cycle?->cart_edited_at) {
            unset($payload['cart_snapshot'], $payload['subtotal'], $payload['shipping_cost'], $payload['total']);
        }

        if ($newCycle) {
            $payload['staff_note']             = null;
            $payload['staff_note_updated_at']  = null;
            $payload['cart_edited_at']         = null;
            $payload['call_status']            = 'not_called';
            $payload['call_status_updated_at'] = null;
            $payload['call_status_updated_by'] = null;
        }

        if ($existing) {
            $existing->update($payload);

            return $existing;
        }

        $payload['phone'] = $phone;

        return IncompleteOrder::create($payload);
    }

    /** Keep the old value when the new one is empty, so a save never wipes good data. */
    private static function keep(mixed $new, mixed $old): mixed
    {
        return ($new === null || $new === '' || $new === []) ? $old : $new;
    }
}

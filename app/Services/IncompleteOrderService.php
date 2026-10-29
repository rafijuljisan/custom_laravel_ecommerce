<?php

namespace App\Services;

use App\Models\IncompleteOrder;

/**
 * Centralized capture/upsert logic for abandoned or in-progress orders,
 * shared by the Checkout & QuickCheckout Livewire components (via
 * HasIncompleteOrderTracking) and the plain-Blade landing page controller.
 *
 * One row is kept per phone number so no data is lost across retries —
 * each save overwrites the latest snapshot and bumps `attempts`.
 */
class IncompleteOrderService
{
    public function save(
        string $source,
        array $data,
        ?string $failedReason = null,
        ?string $landingSlug = null
    ): ?IncompleteOrder {
        $rawPhone = trim((string) ($data['phone'] ?? ''));
        $name     = trim((string) ($data['name'] ?? ''));

        // Phone is our identity key — without it we can't dedupe or ever
        // follow up, and without a name it's too thin to be useful.
        if ($rawPhone === '' || $name === '') {
            return null;
        }

        $phone = $this->normalizePhone($rawPhone);

        $existing = IncompleteOrder::where('phone', $phone)->first();

        $payload = [
            'name'             => $name,
            'email'            => $data['email'] ?? ($existing->email ?? null),
            'shipping_address' => $data['address'] ?? ($existing->shipping_address ?? null),
            'city'             => $data['city'] ?? ($existing->city ?? null),
            'postal_code'      => $data['postal_code'] ?? ($existing->postal_code ?? null),
            'shipping_zone_id' => $data['shipping_zone_id'] ?? ($existing->shipping_zone_id ?? null),
            'cart_snapshot'    => $data['cart_snapshot'] ?? ($existing->cart_snapshot ?? null),
            'subtotal'         => $data['subtotal'] ?? ($existing->subtotal ?? null),
            'shipping_cost'    => $data['shipping_cost'] ?? ($existing->shipping_cost ?? null),
            'total'            => $data['total'] ?? ($existing->total ?? null),
            'source'           => $source,
            'landing_slug'     => $landingSlug ?? ($existing->landing_slug ?? null),
            'status'           => 'pending',
            'ip_address'       => request()->ip(),
            // incomplete_orders.user_agent may be varchar(255); in-app browsers (e.g. Facebook) can exceed it.
            'user_agent'       => ($ua = request()->userAgent()) ? mb_substr($ua, 0, 255) : null,
            // Meta attribution: captured now because the customer's cookies/referer
            // are gone by the time an admin confirms the order by phone.
            // A later save without the cookie never overwrites an existing value.
            'fbc'              => request()->cookie('_fbc') ?: ($existing->fbc ?? null),
            'fbp'              => request()->cookie('_fbp') ?: ($existing->fbp ?? null),
            'ttclid'           => request()->cookie('ttclid') ?: ($existing->ttclid ?? null),
            'ttp'              => request()->cookie('_ttp') ?: ($existing->ttp ?? null),
            'landing_url'      => ($ref = request()->headers->get('referer'))
                                    ? mb_substr($ref, 0, 500)
                                    : ($existing->landing_url ?? null),
            'last_activity_at' => now(),
        ];

        // Never let a routine live-autosave wipe out a previously recorded
        // failure reason — only a fresh failure should overwrite it.
        // Marketing attribution. A later autosave that only sees "direct" never erases a real source.
        $attribution = TrafficSource::fromRequest(request());

        if ($existing && $existing->traffic_source && $attribution['traffic_source'] === 'direct') {
            $attribution = $existing->only(TrafficSource::COLUMNS);
        }

        $payload = array_merge($payload, $attribution);

        $payload['failed_reason'] = $failedReason ?? ($existing->failed_reason ?? null);

        if ($existing) {
            $payload['attempts'] = $existing->attempts + 1;
            $existing->update($payload);
            return $existing;
        }

        $payload['phone']    = $phone;
        $payload['attempts'] = 1;

        return IncompleteOrder::create($payload);
    }

    public function markRecovered(?string $phone): void
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return;
        }

        IncompleteOrder::where('phone', $this->normalizePhone($phone))
            ->where('status', '!=', 'recovered')
            ->update(['status' => 'recovered']);
    }

    /**
     * Mirrors Admin\Orders::normalizePhone() so the same customer is
     * matched consistently across checkout, quick checkout, and landing.
     */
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

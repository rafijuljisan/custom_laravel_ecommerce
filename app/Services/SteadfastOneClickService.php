<?php

namespace App\Services;

use App\Exceptions\CourierBookingException;
use App\Models\Order;
use App\Support\BdPhone;
use Illuminate\Support\Facades\Log;

/**
 * Decides whether an order can be booked with Steadfast in one click, and books it.
 * The location is never guessed: it must exist in Steadfast's live list.
 */
class SteadfastOneClickService
{
    public const BOOKABLE_STATUSES = ['pending', 'processing'];

    /** Old spelling => current spelling. Applied to both sides before comparing. */
    private const ALIASES = [
        'chittagong' => 'chattogram',
        'comilla'    => 'cumilla',
        'bogra'      => 'bogura',
        'jessore'    => 'jashore',
        'barisal'    => 'barishal',
    ];

    /** @var array<string, array<int, string>>|null */
    private ?array $places = null;

    private bool $placesFailed = false;

    /**
     * @return array{eligible: bool, ready: bool, district: ?string, thana: ?string, reason: ?string, token: ?string}
     */
    public function resolve(Order $order): array
    {
        if ($order->courier || $order->isDirectDelivery() || ! in_array($order->status, self::BOOKABLE_STATUSES, true)) {
            return $this->result(false);
        }

        $places = $this->places();

        if ($places === null) {
            return $this->result(true, reason: "Steadfast's district list is unavailable.");
        }

        $districts = array_keys($places);
        $data      = $order->address_ai_data ?? [];
        $aiFresh   = $order->address_ai_status === 'ready'
            && trim((string) $order->shipping_address) === (string) ($data['source'] ?? '');

        $district   = null;
        $thana      = null;
        $aiDistrict = null;

        if ($aiFresh) {
            $aiDistrict = $this->match((string) ($data['district'] ?? ''), $districts);
            $district   = $aiDistrict;
            $thana      = $district ? $this->match((string) ($data['thana'] ?? ''), $places[$district]) : null;
        }

        // Fall back to the saved fields (accepted suggestion or typed by staff).
        if (! $thana) {
            $saved = $this->match((string) $order->city, $districts);

            if ($saved && (! $aiDistrict || $aiDistrict === $saved)) {
                $district = $saved;
                $thana    = $this->match((string) $order->postal_code, $places[$saved]);
            }
        }

        $cityDistrict = $this->match((string) $order->city, $districts);

        $reason = match (true) {
            $order->address_ai_status === 'queued' && $order->address_ai_at?->gt(now()->subMinutes(5))
                => 'AI is still checking the address.',
            ! $district => 'District could not be matched.',
            ! $thana    => 'Thana could not be matched.',
            $cityDistrict !== null && $cityDistrict !== $district
                => "Customer city says {$cityDistrict}, but the address looks like {$district}.",
            BdPhone::normalize($order->customer_phone) === null => 'Phone number is invalid.',
            default => null,
        };

        return $this->result(true, $district, $thana, $reason);
    }

    /** Payload for the mobile app. Null when one-click does not apply to this order. */
    public function toApi(Order $order): ?array
    {
        $match = $this->resolve($order);

        if (! $match['eligible']) {
            return null;
        }

        return [
            'ready'      => $match['ready'],
            'district'   => $match['district'],
            'thana'      => $match['thana'],
            'reason'     => $match['reason'],
            'token'      => $match['token'],
            'cod_amount' => $order->payment_method === 'cod' ? (float) $order->total : 0.0,
        ];
    }

    /**
     * @param  iterable<Order>  $orders
     * @return array<int, array<string, mixed>>
     */
    public function resolveMany(iterable $orders): array
    {
        $results = [];

        foreach ($orders as $order) {
            $results[$order->id] = $this->resolve($order);
        }

        return $results;
    }

    /**
     * $token is what the staff member saw on the button. If the location has
     * changed since then, nothing is booked.
     *
     * @throws CourierBookingException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function book(Order $order, ?string $token = null, string $via = 'one-click'): Order
    {
        $match = $this->resolve($order);

        if (! $match['ready']) {
            throw new CourierBookingException($match['reason'] ?? 'This order cannot be booked in one click.', 422);
        }

        if ($token !== null && $token !== $match['token']) {
            throw new CourierBookingException('The delivery location changed. Check the new one and click again.', 409);
        }

        return app(CourierBookingService::class)->book($order, [
            'courier'       => 'steadfast',
            'district_name' => $match['district'],
            'thana_name'    => $match['thana'],
        ], $via);
    }

    /** @return array<string, array<int, string>>|null */
    private function places(): ?array
    {
        if ($this->places !== null || $this->placesFailed) {
            return $this->places;
        }

        try {
            return $this->places = app(CourierService::class)->steadfast()->policeStations();
        } catch (\Throwable $e) {
            Log::warning('One-click booking: Steadfast list unavailable: ' . $e->getMessage());
            $this->placesFailed = true;

            return null;
        }
    }

    private function match(string $value, array $options): ?string
    {
        $value = $this->key($value);

        if ($value === '') {
            return null;
        }

        foreach ($options as $option) {
            if ($this->key((string) $option) === $value) {
                return (string) $option;
            }
        }

        return null;
    }

    private function key(string $value): string
    {
        $value = mb_strtolower((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $value));

        return strtr($value, self::ALIASES);
    }

    private function result(bool $eligible, ?string $district = null, ?string $thana = null, ?string $reason = null): array
    {
        $ready = $eligible && $reason === null && $district && $thana;

        return [
            'eligible' => $eligible,
            'ready'    => (bool) $ready,
            'district' => $district,
            'thana'    => $thana,
            'reason'   => $reason,
            'token'    => $ready ? substr(md5($district . '|' . $thana), 0, 12) : null,
        ];
    }
}

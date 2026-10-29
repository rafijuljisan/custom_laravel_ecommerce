<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\SteadfastPickupRequest;
use Illuminate\Support\Facades\Log;

class SteadfastPickupService
{
    /** @return array{address_id: string, police_station_id: string, address: string, contact: string} */
    public function settings(): array
    {
        $get = fn (string $key) => trim((string) Setting::get($key, ''));

        return [
            'address_id'        => $get('steadfast_pickup_address_id'),
            'police_station_id' => $get('steadfast_pickup_police_station_id'),
            'address'           => $get('steadfast_pickup_address'),
            'contact'           => $get('steadfast_pickup_contact'),
        ];
    }

    public function isConfigured(): bool
    {
        $cfg = $this->settings();

        return ! in_array('', $cfg, true) && preg_match('/^01[3-9][0-9]{8}$/', $cfg['contact']) === 1;
    }

    public function summary(): string
    {
        $cfg = $this->settings();

        return trim($cfg['address'] . ($cfg['contact'] !== '' ? ' · ' . $cfg['contact'] : ''));
    }

    /**
     * Steadfast reports no rider/acceptance info for pickups, so the state is derived:
     *  idle      – no Steadfast parcels waiting in Processing
     *  requested – parcels waiting and a pickup was requested in the last 24h
     *  needed    – parcels waiting and no request in the last 24h
     *
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $waiting = Order::where('courier', 'steadfast')->where('status', 'processing')->count();
        $latest  = SteadfastPickupRequest::orderByDesc('requested_at')->first();

        $requestedAt    = $latest?->requested_at;
        $requestedToday = (bool) ($requestedAt
            && $requestedAt->copy()->timezone('Asia/Dhaka')->isSameDay(now('Asia/Dhaka')));
        $recent         = (bool) ($requestedAt && $requestedAt->gte(now()->subHours(24)));

        return [
            'state' => match (true) {
                $waiting === 0 => 'idle',
                $recent        => 'requested',
                default        => 'needed',
            },
            'waiting'              => $waiting,
            'requested_today'      => $requestedToday,
            // Green-button rule: requested today (Dhaka time) at or after 9:00 AM.
            'requested_after_nine' => (bool) ($requestedAt
                && $requestedAt->gte(now('Asia/Dhaka')->startOfDay()->addHours(9))),
            'last_requested_at'    => $requestedAt?->toIso8601String(),
            'last_pickup_id'       => $latest?->steadfast_pickup_id,
            'last_estimated_qty'   => $latest?->estimated_qty,
        ];
    }

    /**
     * @return array{already_pending: bool}
     *
     * @throws \DomainException when pickup settings are missing/invalid
     * @throws \Throwable       when Steadfast rejects or cannot be reached
     */
    public function request(?int $quantity, ?string $note, ?int $userId): array
    {
        if (! $this->isConfigured()) {
            throw new \DomainException(
                'Pickup details are missing or invalid. Fix them at Settings → Courier → Steadfast → Pickup Request on the web admin.'
            );
        }

        $cfg = $this->settings();

        $payload = [
            'address_id'        => (int) $cfg['address_id'],
            'police_station_id' => (int) $cfg['police_station_id'],
            'address'           => $cfg['address'],
            'contact_number'    => $cfg['contact'],
        ];

        if ($quantity !== null) {
            $payload['estim_qty'] = $quantity;
        }

        $note = trim((string) $note);
        if ($note !== '') {
            $payload['note'] = $note;
        }

        $result = app(CourierService::class)->steadfast()->requestPickup($payload);

        // A DB problem must never hide a request that Steadfast already accepted.
        try {
            SteadfastPickupRequest::upsertFromSteadfast(
                array_merge([
                    'user_address_id'   => $payload['address_id'],
                    'police_station_id' => $payload['police_station_id'],
                    'pickup_location'   => $payload['address'],
                    'contact_number'    => $payload['contact_number'],
                    'estim_qty'         => $payload['estim_qty'] ?? null,
                    'note'              => $payload['note'] ?? null,
                ], (array) ($result['data'] ?? [])),
                [
                    'requested_by'    => $userId,
                    'already_pending' => (bool) $result['already_pending'],
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Could not save Steadfast pickup request locally (API): ' . $e->getMessage());
        }

        Log::info('Steadfast pickup requested (API)', [
            'by'              => $userId,
            'payload'         => $payload,
            'already_pending' => $result['already_pending'],
            'pickup_id'       => $result['data']['id'] ?? null,
        ]);

        return ['already_pending' => (bool) $result['already_pending']];
    }
}

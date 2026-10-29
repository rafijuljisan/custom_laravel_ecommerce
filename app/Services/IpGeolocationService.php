<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IpGeolocationService
{
    /**
     * Free ip-api.com endpoint (HTTP only, 45 requests/minute).
     * For HTTPS and commercial use, buy their Pro plan and change this URL to
     * https://pro.ip-api.com/json/{ip} with a ?key=... query parameter.
     */
    private const ENDPOINT = 'http://ip-api.com/json/';
    private const FIELDS   = 'status,message,country,countryCode,regionName,city,lat,lon,isp,mobile,proxy,hosting,query';

    /**
     * @return array<string, mixed> ['status' => 'success', ...] or ['status' => 'fail', 'message' => '...']
     */
    public function lookup(string $ip): array
    {
        $ip = trim($ip);

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return $this->fail('Invalid IP address.');
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $this->fail('This is a private/local IP, so it has no location. Check your proxy settings (see TrustProxies).');
        }

        $cacheKey = 'ip-geo:' . $ip;

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        // A recent failure (rate limit, timeout) is remembered briefly so every
        // Livewire re-render doesn't retry the request and block the page.
        if ($failed = Cache::get($cacheKey . ':fail')) {
            return $failed;
        }

        try {
            $response = Http::timeout(5)->acceptJson()->get(self::ENDPOINT . $ip, ['fields' => self::FIELDS]);
        } catch (\Throwable $e) {
            Log::warning('IP geolocation request failed: ' . $e->getMessage());
            return $this->fail('Could not reach the IP lookup service.', $ip);
        }

        if ($response->status() === 429) {
            return $this->fail('Lookup rate limit reached (45/min). Try again in a minute.', $ip);
        }

        if (! $response->ok()) {
            return $this->fail('IP lookup service returned an error (' . $response->status() . ').', $ip);
        }

        $data = (array) $response->json();

        if (($data['status'] ?? '') !== 'success') {
            return $this->fail((string) ($data['message'] ?? 'Lookup failed.'));
        }

        Cache::put($cacheKey, $data, now()->addDays(30));

        return $data;
    }

    /**
     * Compares the IP's area with the order's address text.
     *
     * @param  array<string, mixed> $geo A successful lookup() result
     * @return array{level: string, label: string, notes: array<int, string>, embed_url: string, map_url: string}
     */
    public function compare(array $geo, Order $order): array
    {
        $notes = [];

        $address = $this->normalize(implode(' ', array_filter([
            $order->city, $order->shipping_address, $order->postal_code,
        ])));

        $ipPlaces = array_filter([
            $this->normalize((string) ($geo['city'] ?? '')),
            $this->normalize((string) ($geo['regionName'] ?? '')),
        ]);

        $matched = false;
        foreach ($ipPlaces as $place) {
            if ($place !== '' && str_contains($address, $place)) {
                $matched = true;
                break;
            }
        }

        $isProxy  = ! empty($geo['proxy']);
        $isHosted = ! empty($geo['hosting']);
        $isMobile = ! empty($geo['mobile']);

        if ($isProxy) {
            $notes[] = 'This IP is a known VPN/proxy.';
        }
        if ($isHosted) {
            $notes[] = 'This IP belongs to a data center/hosting provider, not a home or mobile connection.';
        }
        if ($isMobile) {
            $notes[] = 'Mobile network: carriers often route traffic through Dhaka, so the location is unreliable.';
        }

        if ($isProxy || $isHosted) {
            $level = 'suspicious';
            $label = 'VPN / proxy / data-center IP';
        } elseif (($geo['countryCode'] ?? '') !== 'BD') {
            $level   = 'mismatch';
            $label   = 'IP is outside Bangladesh';
            $notes[] = 'IP country: ' . ($geo['country'] ?? 'unknown') . '.';
        } elseif (! preg_match('/[a-z]/', $address)) {
            $level   = 'unknown';
            $label   = "Can't compare automatically";
            $notes[] = 'The order address has no English text. Compare it with the map by eye.';
        } elseif ($matched) {
            $level = 'match';
            $label = 'IP area matches the order address';
        } elseif ($isMobile) {
            $level = 'unreliable';
            $label = 'Mobile network: location not reliable';
        } else {
            $level   = 'mismatch';
            $label   = 'IP area does not match the order address';
            $notes[] = 'IP area: ' . trim(($geo['city'] ?? '') . ', ' . ($geo['regionName'] ?? ''), ', ') . '.';
        }

        $lat = (float) ($geo['lat'] ?? 0);
        $lon = (float) ($geo['lon'] ?? 0);

        return [
            'level'     => $level,
            'label'     => $label,
            'notes'     => $notes,
            'embed_url' => sprintf(
                'https://www.openstreetmap.org/export/embed.html?bbox=%.5f,%.5f,%.5f,%.5f&layer=mapnik&marker=%.5f,%.5f',
                $lon - 0.06, $lat - 0.04, $lon + 0.06, $lat + 0.04, $lat, $lon
            ),
            'map_url'   => sprintf('https://www.openstreetmap.org/?mlat=%.5f&mlon=%.5f#map=12/%.5f/%.5f', $lat, $lon, $lat, $lon),
        ];
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/\b(division|district|city)\b/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** @return array{status: string, message: string} */
    private function fail(string $message, ?string $ip = null): array
    {
        $result = ['status' => 'fail', 'message' => $message];

        if ($ip) {
            Cache::put('ip-geo:' . $ip . ':fail', $result, now()->addSeconds(60));
        }

        return $result;
    }
}

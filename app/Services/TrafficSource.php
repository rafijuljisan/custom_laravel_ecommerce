<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use Illuminate\Http\Request;

/**
 * Single place that decides WHERE an order came from.
 * Used by the capture middleware, every order-creation path, the admin UI and the backfill command.
 */
class TrafficSource
{
    public const FIRST_COOKIE         = 'ts_first';
    public const LAST_COOKIE          = 'ts_last';
    public const FIRST_COOKIE_MINUTES = 129600; // 90 days
    public const LAST_COOKIE_MINUTES  = 43200;  // 30 days

    /** key => label (single source of truth for badges, filters, CSV). */
    public const SOURCES = [
        'facebook_ads'      => 'Facebook / Instagram Ads',
        'tiktok_ads'        => 'TikTok Ads',
        'google_ads'        => 'Google Ads',
        'messenger_ads'     => 'Messenger (Ads)',
        'messenger'         => 'Messenger',
        'whatsapp'          => 'WhatsApp',
        'phone'             => 'Phone Call',
        'facebook_organic'  => 'Facebook (Organic)',
        'instagram_organic' => 'Instagram (Organic)',
        'tiktok_organic'    => 'TikTok (Organic)',
        'youtube'           => 'YouTube',
        'google_organic'    => 'Google (Search)',
        'email'             => 'Email / SMS',
        'referral'          => 'Other Website',
        'direct'            => 'Direct',
        'manual_other'      => 'Manual / Other',
    ];

    /** Choices staff can pick when creating an order by hand. */
    public const MANUAL_SOURCES = ['messenger_ads', 'messenger', 'whatsapp', 'phone', 'manual_other'];

    /** Columns copied onto orders / incomplete_orders. */
    public const COLUMNS = [
        'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'utm_id', 'fbclid', 'gclid', 'referrer_host',
        'last_touch_source', 'last_touch',
    ];

    private const PAID_MEDIUMS = [
        'cpc', 'ppc', 'paid', 'paidsocial', 'paid-social', 'paid_social',
        'display', 'cpm', 'ads', 'ad', 'paid_ad', 'paid-ad',
    ];

    private const TOUCH_FIELDS = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'fbclid', 'ttclid',
    ];

    // ── Labels ──────────────────────────────────────────────────────────

    public static function label(?string $key): string
    {
        return $key && isset(self::SOURCES[$key]) ? self::SOURCES[$key] : 'Unknown';
    }

    // ── Building a touch ────────────────────────────────────────────────

    public static function touchFromRequest(Request $request): array
    {
        return self::buildTouch(
            (array) $request->query(),
            self::externalReferrerHost($request),
            (string) $request->userAgent(),
            '/' . ltrim($request->path(), '/')
        );
    }

    /** Used by the backfill command: landing_url normally still contains the original query string. */
    public static function touchFromUrl(?string $url, string $userAgent = ''): array
    {
        $query = [];

        if ($url) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        }

        return self::buildTouch(is_array($query) ? $query : [], null, $userAgent, null);
    }

    public static function buildTouch(array $query, ?string $referrerHost, string $userAgent = '', ?string $landingPath = null): array
    {
        $clean = function ($value): ?string {
            return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 150) : null;
        };

        $touch = [];

        foreach (self::TOUCH_FIELDS as $field) {
            $touch[$field] = $clean($query[$field] ?? null);
        }

        $touch['gclid'] = $clean($query['gclid'] ?? null)
            ?? $clean($query['gbraid'] ?? null)
            ?? $clean($query['wbraid'] ?? null);

        $touch['referrer_host'] = $referrerHost ? mb_substr($referrerHost, 0, 120) : null;
        $touch['landing_path']  = $landingPath ? mb_substr($landingPath, 0, 120) : null;
        $touch['at']            = now()->toDateTimeString();
        $touch['source']        = self::classify($touch, $userAgent);

        // "Weak" = guessed from the in-app-browser user agent only (no UTM, click id or referrer).
        $touch['weak'] = $touch['source'] !== 'direct'
            && ! $touch['utm_source'] && ! $touch['fbclid'] && ! $touch['gclid']
            && ! $touch['ttclid'] && ! $touch['referrer_host'];

        return $touch;
    }

    /** 0 = direct, 1 = weak guess, 2 = real marketing signal. */
    public static function rank(array $touch): int
    {
        if (($touch['source'] ?? 'direct') === 'direct') {
            return 0;
        }

        return ! empty($touch['weak']) ? 1 : 2;
    }

    public static function classify(array $t, string $ua = ''): string
    {
        $src  = strtolower(str_replace(['-', ' ', '.'], '_', trim((string) ($t['utm_source'] ?? ''))));
        $med  = strtolower(trim((string) ($t['utm_medium'] ?? '')));
        $host = strtolower((string) ($t['referrer_host'] ?? ''));

        $hasFb = ! empty($t['fbclid']);
        $hasTt = ! empty($t['ttclid']);
        $hasG  = ! empty($t['gclid']);

        // 1) Explicit UTM tags win.
        if ($src !== '') {
            $paid = in_array($med, self::PAID_MEDIUMS, true) || str_ends_with($src, '_ads') || str_ends_with($src, '_ad');
            $base = (string) preg_replace('/_ads?$/', '', $src);

            if (in_array($base, ['messenger', 'fb_messenger', 'facebook_messenger', 'm_me'], true)) {
                return $paid ? 'messenger_ads' : 'messenger';
            }

            if (in_array($base, ['facebook', 'fb', 'meta'], true)) {
                return ($paid || ($med === '' && $hasFb)) ? 'facebook_ads' : 'facebook_organic';
            }

            if (in_array($base, ['instagram', 'ig'], true)) {
                return ($paid || ($med === '' && $hasFb)) ? 'facebook_ads' : 'instagram_organic';
            }

            if (in_array($base, ['tiktok', 'tt'], true)) {
                return ($paid || $hasTt) ? 'tiktok_ads' : 'tiktok_organic';
            }

            if (in_array($base, ['google', 'adwords'], true)) {
                return ($paid || $hasG) ? 'google_ads' : 'google_organic';
            }

            if (in_array($base, ['youtube', 'yt'], true)) {
                return 'youtube';
            }

            if (in_array($base, ['whatsapp', 'wa'], true)) {
                return 'whatsapp';
            }

            if (in_array($base, ['email', 'mail', 'newsletter', 'sms'], true)) {
                return 'email';
            }

            return 'referral';
        }

        // 2) Ad click ids.
        if ($hasTt) {
            return 'tiktok_ads';
        }

        if ($hasG) {
            return 'google_ads';
        }

        // 3) Messenger (in-app browser or referrer).
        $messengerUa   = (bool) preg_match('/MessengerForiOS|MessengerLite|Orca-Android|FB_IAB\/MESSENGER/i', $ua);
        $messengerHost = (bool) preg_match('/(^|\.)(messenger\.com|m\.me)$/', $host);

        if ($messengerUa || $messengerHost) {
            return $hasFb ? 'messenger_ads' : 'messenger';
        }

        // 4) fbclid with no UTM. NOTE: Facebook also appends fbclid to organic link clicks,
        //    so add UTMs to your ads for a reliable paid / organic split.
        if ($hasFb) {
            return 'facebook_ads';
        }

        // 5) Referrer host.
        if ($host !== '') {
            return match (true) {
                (bool) preg_match('/(^|\.)(facebook\.com|fb\.com|fb\.me|fb\.watch)$/', $host)            => 'facebook_organic',
                (bool) preg_match('/(^|\.)instagram\.com$/', $host)                                      => 'instagram_organic',
                (bool) preg_match('/(^|\.)tiktok\.com$/', $host)                                         => 'tiktok_organic',
                (bool) preg_match('/(^|\.)(youtube\.com|youtu\.be)$/', $host)                            => 'youtube',
                (bool) preg_match('/(^|\.)(google\.[a-z.]{2,}|bing\.com|duckduckgo\.com|yahoo\.[a-z.]{2,}|yandex\.[a-z.]{2,})$/', $host) => 'google_organic',
                (bool) preg_match('/(^|\.)(whatsapp\.com|wa\.me)$/', $host)                              => 'whatsapp',
                default                                                                                  => 'referral',
            };
        }

        // 6) In-app browsers strip the referrer: weak hint only.
        if (preg_match('/FBAN|FBAV|FB_IAB/i', $ua)) {
            return 'facebook_organic';
        }

        if (preg_match('/Instagram/i', $ua)) {
            return 'instagram_organic';
        }

        if (preg_match('/musical_ly|BytedanceWebview|TikTok/i', $ua)) {
            return 'tiktok_organic';
        }

        return 'direct';
    }

    private static function externalReferrerHost(Request $request): ?string
    {
        $ref = (string) $request->headers->get('referer', '');

        if ($ref === '') {
            return null;
        }

        $refHost  = strtolower((string) preg_replace('/^www\./i', '', (string) parse_url($ref, PHP_URL_HOST)));
        $siteHost = strtolower((string) preg_replace('/^www\./i', '', $request->getHost()));

        if ($refHost === '' || $refHost === $siteHost || str_ends_with($refHost, '.' . $siteHost)) {
            return null;
        }

        return $refHost;
    }

    // ── Cookies ─────────────────────────────────────────────────────────

    public static function encodeCookie(array $touch): string
    {
        return (string) json_encode(array_filter($touch, fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE);
    }

    public static function decodeCookie($raw): ?array
    {
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);

        if (! is_array($data) || ! isset($data['source']) || ! isset(self::SOURCES[$data['source']])) {
            return null;
        }

        return $data;
    }

    // ── Columns to store on an order / incomplete order ─────────────────

    /** From the live request cookies (checkout, quick checkout, landing pages). */
    public static function fromRequest(Request $request): array
    {
        $first = self::decodeCookie($request->cookie(self::FIRST_COOKIE));
        $last  = self::decodeCookie($request->cookie(self::LAST_COOKIE));

        // Cookies missing or weaker than the page URL (page cache, in-app browser, cookie loss):
        // recover the attribution from the page URL sent in the Referer header.
        $fromReferer = self::touchFromReferer($request);

        if ($fromReferer && self::rank($fromReferer) === 2) {
            if (! $first || self::rank($first) < 2) {
                $first = $fromReferer;
            }

            if (! $last) {
                $last = $fromReferer;
            }
        }

        // Visitors who arrived before the middleware existed: fall back to the pixel cookies.
        if (! $first && ! $last) {
            if ($request->cookie('ttclid')) {
                $first = ['source' => 'tiktok_ads'];
            } elseif ($request->cookie('_fbc')) {
                $first = ['source' => 'facebook_ads'];
            }
        }

        $first ??= $last;

        return self::toColumns($first, $last);
    }

    /** Builds a touch from the query string of the page that sent this request (same-origin Referer). */
    private static function touchFromReferer(Request $request): ?array
    {
        $referer = (string) $request->headers->get('referer', '');

        if ($referer === '' || ! str_contains($referer, '?')) {
            return null;
        }

        $refHost  = strtolower((string) preg_replace('/^www\./i', '', (string) parse_url($referer, PHP_URL_HOST)));
        $siteHost = strtolower((string) preg_replace('/^www\./i', '', $request->getHost()));

        // Only trust our own pages; external referrers are handled by the middleware.
        if ($refHost === '' || $refHost !== $siteHost) {
            return null;
        }

        return self::touchFromUrl($referer, (string) $request->userAgent());
    }

    /** Admin converted an incomplete order: keep the customer's original attribution. */
    public static function fromIncomplete(IncompleteOrder $io): array
    {
        $source = $io->traffic_source
            ?: ($io->ttclid ? 'tiktok_ads' : ($io->fbc ? 'facebook_ads' : 'direct'));

        $columns = [];

        foreach (self::COLUMNS as $column) {
            $columns[$column] = $io->{$column};
        }

        $columns['traffic_source'] = $source;

        return $columns;
    }

    /** Staff typed the order in by hand (Messenger / WhatsApp / phone ...). */
    public static function forManual(?string $source): array
    {
        $key = in_array($source, self::MANUAL_SOURCES, true) ? $source : 'manual_other';

        $columns = array_fill_keys(self::COLUMNS, null);
        $columns['traffic_source'] = $key;

        return $columns;
    }

    private static function toColumns(?array $first, ?array $last): array
    {
        $first ??= [];

        return [
            'traffic_source'    => $first['source'] ?? 'direct',
            'utm_source'        => $first['utm_source'] ?? null,
            'utm_medium'        => $first['utm_medium'] ?? null,
            'utm_campaign'      => $first['utm_campaign'] ?? null,
            'utm_term'          => $first['utm_term'] ?? null,
            'utm_content'       => $first['utm_content'] ?? null,
            'utm_id'            => $first['utm_id'] ?? null,
            'fbclid'            => $first['fbclid'] ?? null,
            'gclid'             => $first['gclid'] ?? null,
            'referrer_host'     => $first['referrer_host'] ?? null,
            'last_touch_source' => $last['source'] ?? null,
            'last_touch'        => $last ?: null,
        ];
    }
}

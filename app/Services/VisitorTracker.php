<?php

namespace App\Services;

use App\Models\PageView;
use App\Models\VisitSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * First-party visitor tracking.
 *
 * The browser (see components/visitor-tracker.blade.php) reports page views and
 * sends a heartbeat. This class validates, de-bots and stores them.
 */
class VisitorTracker
{
    public const VISITOR_COOKIE  = 'cv_vid';
    public const SESSION_COOKIE  = 'cv_sid';
    public const SESSION_MINUTES = 30;
    public const VISITOR_MINUTES = 1051200; // 2 years

    private const BOT_PATTERN = '/(bot|crawl|spider|slurp|headless|lighthouse|pagespeed|gtmetrix|pingdom|monitor|facebookexternalhit|facebookcatalog|bingpreview|python|curl|wget|httpclient|libwww|go-http|node-fetch|axios|scrapy|phantomjs|puppeteer|playwright|selenium)/i';

    private const BLOCKED_PATHS = ['/admin', '/livewire', '/_t'];

    /** [host regex, display name, medium] */
    private const HOST_MAP = [
        ['/(^|\.)google\.[a-z.]{2,}$/',                       'Google',     'search'],
        ['/(^|\.)bing\.com$/',                                'Bing',       'search'],
        ['/(^|\.)duckduckgo\.com$/',                          'DuckDuckGo', 'search'],
        ['/(^|\.)yahoo\.[a-z.]{2,}$/',                        'Yahoo',      'search'],
        ['/(^|\.)yandex\.[a-z.]{2,}$/',                       'Yandex',     'search'],
        ['/(^|\.)(facebook\.com|fb\.com|fb\.me|fb\.watch)$/', 'Facebook',   'social'],
        ['/(^|\.)instagram\.com$/',                           'Instagram',  'social'],
        ['/(^|\.)messenger\.com$/',                           'Messenger',  'social'],
        ['/(^|\.)(youtube\.com|youtu\.be)$/',                 'YouTube',    'social'],
        ['/(^|\.)tiktok\.com$/',                              'TikTok',     'social'],
        ['/(^|\.)(twitter\.com|x\.com|t\.co)$/',              'X',          'social'],
        ['/(^|\.)(linkedin\.com|lnkd\.in)$/',                 'LinkedIn',   'social'],
        ['/(^|\.)(pinterest\.[a-z.]{2,}|pin\.it)$/',          'Pinterest',  'social'],
        ['/(^|\.)(whatsapp\.com|wa\.me)$/',                   'WhatsApp',   'social'],
        ['/(^|\.)(t\.me|telegram\.org)$/',                    'Telegram',   'social'],
        ['/(^|\.)reddit\.com$/',                              'Reddit',     'social'],
    ];

    private const UTM_ALIASES = [
        'fb'        => 'Facebook',
        'facebook'  => 'Facebook',
        'ig'        => 'Instagram',
        'instagram' => 'Instagram',
        'google'    => 'Google',
        'youtube'   => 'YouTube',
        'yt'        => 'YouTube',
        'tiktok'    => 'TikTok',
        'whatsapp'  => 'WhatsApp',
        'messenger' => 'Messenger',
        'twitter'   => 'X',
        'x'         => 'X',
        'telegram'  => 'Telegram',
        'bing'      => 'Bing',
    ];

    /**
     * Record a page view.
     *
     * @return array{status: string, visitor?: string, session?: string}
     */
    public function trackPageView(Request $request): array
    {
        if ($this->shouldIgnore($request)) {
            return ['status' => 'ignored'];
        }

        $path = $this->normalisePath((string) $request->input('path', '/'));

        if ($path === null) {
            return ['status' => 'ignored'];
        }

        $title = mb_substr(trim(strip_tags((string) $request->input('title', ''))), 0, 160);
        $now   = now();

        $visitorKey = $this->validKey($request->cookie(self::VISITOR_COOKIE)) ?? $this->newKey();
        $sessionKey = $this->validKey($request->cookie(self::SESSION_COOKIE));

        $session = $sessionKey
            ? VisitSession::where('session_key', $sessionKey)->where('visitor_key', $visitorKey)->first()
            : null;

        // A session that has been idle longer than the window is over.
        if ($session && $session->last_seen_at->lt($now->copy()->subMinutes(self::SESSION_MINUTES))) {
            $session = null;
        }

        if ($session) {
            $session->increment('page_views', 1, [
                'current_path' => $path,
                'last_seen_at' => $now,
            ]);
        } else {
            $session = $this->startSession($request, $visitorKey, $this->newKey(), $path, $now);
        }

        PageView::create([
            'visit_session_id' => $session->id,
            'visitor_key'      => $visitorKey,
            'path'             => $path,
            'title'            => $title !== '' ? $title : null,
            'created_at'       => $now,
        ]);

        return [
            'status'  => 'ok',
            'visitor' => $visitorKey,
            'session' => $session->session_key,
        ];
    }

    /**
     * Heartbeat: keeps the visitor "live" and the session cookie alive.
     *
     * @return array{status: string, visitor?: string, session?: string}
     */
    public function ping(Request $request): array
    {
        if ($this->shouldIgnore($request)) {
            return ['status' => 'ignored'];
        }

        $visitorKey = $this->validKey($request->cookie(self::VISITOR_COOKIE));
        $sessionKey = $this->validKey($request->cookie(self::SESSION_COOKIE));

        if (! $visitorKey || ! $sessionKey) {
            return ['status' => 'missing'];
        }

        $updated = VisitSession::where('session_key', $sessionKey)
            ->where('visitor_key', $visitorKey)
            ->update(['last_seen_at' => now()]);

        if ($updated === 0) {
            return ['status' => 'missing'];
        }

        return [
            'status'  => 'ok',
            'visitor' => $visitorKey,
            'session' => $sessionKey,
        ];
    }

    // ── Session creation ────────────────────────────────────────────────

    private function startSession(Request $request, string $visitorKey, string $sessionKey, string $path, Carbon $now): VisitSession
    {
        $ua = (string) $request->userAgent();

        [$source, $medium, $referrerHost] = $this->classifySource($request);
        [$country, $city]                 = $this->geo($request);

        return VisitSession::create([
            'session_key'   => $sessionKey,
            'visitor_key'   => $visitorKey,
            'source'        => $source,
            'medium'        => $medium,
            'referrer_host' => $referrerHost,
            'landing_path'  => $path,
            'current_path'  => $path,
            'device'        => $this->device($ua),
            'browser'       => $this->browser($ua),
            'os'            => $this->os($ua),
            'country'       => $country,
            'city'          => $city,
            'page_views'    => 1,
            'started_at'    => $now,
            'last_seen_at'  => $now,
        ]);
    }

    // ── Filtering ───────────────────────────────────────────────────────

    private function shouldIgnore(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        if (strlen($ua) < 20 || preg_match(self::BOT_PATTERN, $ua)) {
            return true;
        }

        $user = $request->user();

        return $user && $user->is_admin;
    }

    private function normalisePath(string $raw): ?string
    {
        $path = parse_url($raw, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            $path = '/';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        if (strlen($path) > 1) {
            $path = rtrim($path, '/') ?: '/';
        }

        $path = mb_substr($path, 0, 255);

        foreach (self::BLOCKED_PATHS as $blocked) {
            if ($path === $blocked || str_starts_with($path, $blocked . '/')) {
                return null;
            }
        }

        return $path;
    }

    // ── Identity ────────────────────────────────────────────────────────

    private function validKey(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-f0-9]{32}$/', $value) ? $value : null;
    }

    private function newKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    // ── Traffic source ──────────────────────────────────────────────────

    /**
     * @return array{0: string, 1: string, 2: ?string} [source, medium, referrer host]
     */
    private function classifySource(Request $request): array
    {
        parse_str(ltrim((string) $request->input('qs', ''), '?'), $query);
        $query = is_array($query) ? $query : [];

        $param = function (string $key) use ($query): string {
            $value = $query[$key] ?? null;

            return is_string($value) ? Str::lower(trim($value)) : '';
        };

        $siteHost = $this->cleanHost($request->getHost());
        $refHost  = $this->cleanHost((string) parse_url((string) $request->input('ref', ''), PHP_URL_HOST));
        $external = $refHost !== '' && $refHost !== $siteHost && ! str_ends_with($refHost, '.' . $siteHost);
        $refStore = $external ? Str::limit($refHost, 120, '') : null;

        // 1) Explicit campaign tags win.
        $utmSource = $param('utm_source');

        if ($utmSource !== '') {
            $source = self::UTM_ALIASES[$utmSource]
                ?? Str::limit(Str::title(str_replace(['-', '_', '+'], ' ', $utmSource)), 50, '');

            $medium = $this->mediumFromUtm($param('utm_medium'))
                ?? $this->mediumForSource($source)
                ?? 'referral';

            return [$source, $medium, $refStore];
        }

        // 2) Google Ads click ids.
        if ($param('gclid') !== '' || $param('gbraid') !== '' || $param('wbraid') !== '') {
            return ['Google', 'paid', $refStore];
        }

        // 3) A real external referrer.
        if ($external) {
            $matched = $this->matchHost($refHost);

            return [
                $matched[0] ?? Str::limit($refHost, 60, ''),
                $matched[1] ?? 'referral',
                $refStore,
            ];
        }

        // 4) Facebook in-app browsers strip the referrer but keep fbclid.
        if ($param('fbclid') !== '') {
            return ['Facebook', 'social', null];
        }

        return ['Direct', 'direct', null];
    }

    private function cleanHost(string $host): string
    {
        return Str::lower((string) preg_replace('/^www\./i', '', trim($host)));
    }

    private function matchHost(string $host): ?array
    {
        foreach (self::HOST_MAP as [$pattern, $name, $medium]) {
            if (preg_match($pattern, $host)) {
                return [$name, $medium];
            }
        }

        return null;
    }

    private function mediumForSource(string $source): ?string
    {
        foreach (self::HOST_MAP as [, $name, $medium]) {
            if ($name === $source) {
                return $medium;
            }
        }

        return null;
    }

    private function mediumFromUtm(string $medium): ?string
    {
        if ($medium === '') {
            return null;
        }

        return match (true) {
            in_array($medium, ['cpc', 'ppc', 'paid', 'paidsocial', 'paid-social', 'paid_social', 'display', 'cpm', 'ads', 'ad'], true) => 'paid',
            in_array($medium, ['email', 'e-mail', 'newsletter', 'sms'], true)                                                       => 'email',
            in_array($medium, ['social', 'social-media', 'sm', 'organic-social'], true)                                              => 'social',
            in_array($medium, ['organic', 'search', 'seo'], true)                                                                    => 'search',
            default                                                                                                                  => 'referral',
        };
    }

    // ── Geo (from CDN / proxy headers) ──────────────────────────────────

    /**
     * @return array{0: ?string, 1: ?string} [country code, city]
     */
    private function geo(Request $request): array
    {
        $country = strtoupper((string) (
            $request->header('CF-IPCountry')
            ?: $request->header('CloudFront-Viewer-Country')
            ?: $request->header('X-Vercel-IP-Country')
            ?: $request->header('X-Country-Code')
            ?: ''
        ));

        // XX = unknown, T1 = Tor
        if (! preg_match('/^[A-Z]{2}$/', $country) || in_array($country, ['XX', 'T1'], true)) {
            $country = null;
        }

        $city = trim(rawurldecode((string) (
            $request->header('CF-IPCity')
            ?: $request->header('CloudFront-Viewer-City')
            ?: $request->header('X-Vercel-IP-City')
            ?: ''
        )));

        return [$country, $city !== '' ? mb_substr($city, 0, 80) : null];
    }

    // ── User-agent parsing ──────────────────────────────────────────────

    private function device(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|android(?!.*mobile)/i', $ua)) {
            return 'tablet';
        }

        if (preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|windows phone/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function browser(string $ua): string
    {
        $map = [
            'Facebook App'     => '/FBAN|FBAV|FB_IAB/i',
            'Instagram App'    => '/Instagram/i',
            'TikTok App'       => '/musical_ly|BytedanceWebview|TikTok/i',
            'Edge'             => '/Edg(e|A|iOS)?\//i',
            'Opera'            => '/OPR\/|Opera/i',
            'Samsung Internet' => '/SamsungBrowser/i',
            'UC Browser'       => '/UCBrowser|UCWEB/i',
            'Firefox'          => '/Firefox|FxiOS/i',
            'Chrome'           => '/Chrome|CriOS/i',
            'Safari'           => '/Safari/i',
            'IE'               => '/MSIE|Trident/i',
        ];

        foreach ($map as $name => $pattern) {
            if (preg_match($pattern, $ua)) {
                return $name;
            }
        }

        return 'Other';
    }

    private function os(string $ua): string
    {
        $map = [
            'Android' => '/Android/i',
            'iOS'     => '/iPhone|iPad|iPod/i',
            'Windows' => '/Windows/i',
            'macOS'   => '/Macintosh|Mac OS X/i',
            'Linux'   => '/Linux|X11/i',
        ];

        foreach ($map as $name => $pattern) {
            if (preg_match($pattern, $ua)) {
                return $name;
            }
        }

        return 'Other';
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\TrafficSource;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stores first-touch / last-touch marketing data in two cookies on public page views.
 * It never blocks or alters the page itself; any failure is swallowed.
 */
class CaptureTrafficSource
{
    private const BOT_PATTERN = '/(bot|crawl|spider|slurp|headless|lighthouse|pagespeed|gtmetrix|pingdom|monitor|facebookexternalhit|facebookcatalog|bingpreview|python|curl|wget|httpclient|libwww|go-http|node-fetch|axios|scrapy|phantomjs|puppeteer|playwright|selenium)/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->capture($request, $response);
        } catch (\Throwable $e) {
            Log::warning('Traffic source capture skipped: ' . $e->getMessage());
        }

        return $response;
    }

    private function capture(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $request->ajax() || ! $response->isSuccessful()) {
            return;
        }

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }

        if ($request->is('admin*', 'livewire*', 'api/*', 'track/*', '_t*', 'storage/*')) {
            return;
        }

        $ua = (string) $request->userAgent();

        if (strlen($ua) < 20 || preg_match(self::BOT_PATTERN, $ua)) {
            return;
        }

        if ($request->user()?->is_admin) {
            return;
        }

        $touch = TrafficSource::touchFromRequest($request);
        $first = TrafficSource::decodeCookie($request->cookie(TrafficSource::FIRST_COOKIE));

        $setFirst = ! $first || TrafficSource::rank($touch) > TrafficSource::rank($first);
        $setLast  = TrafficSource::rank($touch) === 2;

        $secure = $request->isSecure();

        if ($setFirst) {
            $response->headers->setCookie(cookie(
                TrafficSource::FIRST_COOKIE,
                TrafficSource::encodeCookie($touch),
                TrafficSource::FIRST_COOKIE_MINUTES,
                '/', null, $secure, true, false, 'lax'
            ));
        }

        if ($setLast) {
            $response->headers->setCookie(cookie(
                TrafficSource::LAST_COOKIE,
                TrafficSource::encodeCookie($touch),
                TrafficSource::LAST_COOKIE_MINUTES,
                '/', null, $secure, true, false, 'lax'
            ));
        }
    }
}

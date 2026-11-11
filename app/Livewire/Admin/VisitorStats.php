<?php

namespace App\Livewire\Admin;

use App\Models\PageView;
use App\Models\VisitSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class VisitorStats extends Component
{
    /** All day / week / month boundaries follow the Dhaka calendar. */
    private const TZ = 'Asia/Dhaka';

    /** A visitor counts as "live" if seen within this many seconds. */
    private const LIVE_SECONDS = 120;

    /** today | 7d | 30d : range used by the breakdown panels */
    public string $range = '7d';

    public function boot(): void
    {
        abort_unless(auth()->check() && auth()->user()->can('dashboard.view'), 403);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('dashboard.visitors'), 403);
    }

    public function setRange(string $range): void
    {
        if (in_array($range, ['today', '7d', '30d'], true)) {
            $this->range = $range;
        }
    }

    // ── Helpers ─────────────────────────────────────────────────────────

    /** Convert a Dhaka moment to the app timezone used by created_at columns. */
    private function appTz(Carbon $date): Carbon
    {
        return $date->copy()->timezone(config('app.timezone'));
    }

    /**
     * Unique visitors, page views and sessions inside a Dhaka-time window.
     *
     * @return array{visitors: int, page_views: int, sessions: int}
     */
    private function periodStats(string $cacheKey, int $ttl, Carbon $from, Carbon $to): array
    {
        return Cache::remember('visitor-stats:' . $cacheKey, $ttl, function () use ($from, $to) {
            $row = PageView::query()
                ->whereBetween('created_at', [$this->appTz($from), $this->appTz($to)])
                ->selectRaw('COUNT(*) as page_views, COUNT(DISTINCT visitor_key) as visitors, COUNT(DISTINCT visit_session_id) as sessions')
                ->first();

            return [
                'visitors'   => (int) ($row->visitors ?? 0),
                'page_views' => (int) ($row->page_views ?? 0),
                'sessions'   => (int) ($row->sessions ?? 0),
            ];
        });
    }

    private function countryName(?string $code): string
    {
        if (! $code) {
            return 'Unknown';
        }

        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-' . $code, 'en');

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return $code;
    }

    private function flag(?string $code): string
    {
        if (! $code || strlen($code) !== 2) {
            return '🌐';
        }

        $offset = 0x1F1E6 - ord('A');

        return mb_chr($offset + ord($code[0]), 'UTF-8') . mb_chr($offset + ord($code[1]), 'UTF-8');
    }

    // ── Live ────────────────────────────────────────────────────────────

    /**
     * @return array{visitors: int, pages: array<int, array{path: string, visitors: int}>}
     */
    private function live(): array
    {
        $since = now()->subSeconds(self::LIVE_SECONDS);

        $visitors = (int) VisitSession::query()
            ->where('last_seen_at', '>=', $since)
            ->distinct()
            ->count('visitor_key');

        $pages = VisitSession::query()
            ->where('last_seen_at', '>=', $since)
            ->whereNotNull('current_path')
            ->selectRaw('current_path, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('current_path')
            ->orderByDesc('visitors')
            ->limit(4)
            ->get()
            ->map(fn ($row) => [
                'path'     => (string) $row->current_path,
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        return ['visitors' => $visitors, 'pages' => $pages];
    }

    // ── Breakdown panels (cached for a minute) ──────────────────────────

    private function breakdown(Carbon $from, Carbon $to): array
    {
        $f = $this->appTz($from);
        $t = $this->appTz($to);

        $sessions = fn () => VisitSession::query()->whereBetween('started_at', [$f, $t]);

        $pages = PageView::query()
            ->whereBetween('created_at', [$f, $t])
            ->selectRaw('path, MAX(title) as title, COUNT(*) as views, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'path'     => (string) $row->path,
                'title'    => $row->title,
                'views'    => (int) $row->views,
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        $sources = $sessions()
            ->selectRaw('source, medium, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('source', 'medium')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'label'    => $row->source ?: 'Direct',
                'meta'     => $row->medium,
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        $devices = $sessions()
            ->selectRaw('device, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('device')
            ->orderByDesc('visitors')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'label'    => ucfirst((string) $row->device),
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        $browsers = $sessions()
            ->selectRaw('browser, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('browser')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'label'    => (string) $row->browser,
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        $countries = $sessions()
            ->selectRaw('country, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('country')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'prefix'   => $this->flag($row->country),
                'label'    => $this->countryName($row->country),
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        $cities = $sessions()
            ->whereNotNull('city')
            ->selectRaw('city, country, COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('city', 'country')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'prefix'   => '📍',
                'label'    => $row->city . ($row->country ? ', ' . $row->country : ''),
                'visitors' => (int) $row->visitors,
            ])
            ->all();

        return compact('pages', 'sources', 'devices', 'browsers', 'countries', 'cities');
    }

    // ── Render ──────────────────────────────────────────────────────────

    public function render()
    {
        $now   = Carbon::now(self::TZ);
        $today = $now->copy()->startOfDay();

        $weekStart  = $now->copy()->startOfWeek(Carbon::SATURDAY)->startOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $yesterday  = $today->copy()->subDay();
        $day        = $today->toDateString();

        $statsToday     = $this->periodStats("today:{$day}", 15, $today, $now);
        $statsYesterday = $this->periodStats("yesterday:{$day}", 300, $yesterday, $today->copy()->subSecond());
        $statsWeek      = $this->periodStats("week:{$weekStart->toDateString()}:{$day}", 60, $weekStart, $now);
        $statsMonth     = $this->periodStats("month:{$monthStart->toDateString()}:{$day}", 60, $monthStart, $now);

        // Lifetime totals come from the session table so pruning page_views never lowers them.
        $total = Cache::remember('visitor-stats:total', 60, function () {
            $row = VisitSession::query()
                ->selectRaw('COUNT(DISTINCT visitor_key) as visitors, COUNT(*) as sessions, COALESCE(SUM(page_views), 0) as page_views')
                ->first();

            $first = VisitSession::query()->min('started_at');

            return [
                'visitors'   => (int) ($row->visitors ?? 0),
                'page_views' => (int) ($row->page_views ?? 0),
                'sessions'   => (int) ($row->sessions ?? 0),
                'since'      => $first
                    ? Carbon::parse($first, config('app.timezone'))->timezone(self::TZ)->format('M j, Y')
                    : null,
            ];
        });

        [$from, $rangeLabel] = match ($this->range) {
            'today' => [$today, 'Today'],
            '30d'   => [$today->copy()->subDays(29), 'Last 30 days'],
            default => [$today->copy()->subDays(6), 'Last 7 days'],
        };

        $panels = Cache::remember(
            "visitor-stats:breakdown:{$this->range}:{$day}",
            60,
            fn () => $this->breakdown($from, $now)
        );

        $rangeTotals = $this->periodStats("range:{$this->range}:{$day}", 60, $from, $now);

        return view('livewire.admin.visitor-stats', [
            'live'           => $this->live(),
            'statsToday'     => $statsToday,
            'statsYesterday' => $statsYesterday,
            'statsWeek'      => $statsWeek,
            'statsMonth'     => $statsMonth,
            'statsTotal'     => $total,
            'trackingSince'  => $total['since'],
            'rangeLabel'     => $rangeLabel,
            'rangeTotals'    => $rangeTotals,
            'panels'         => $panels,
        ]);
    }
}

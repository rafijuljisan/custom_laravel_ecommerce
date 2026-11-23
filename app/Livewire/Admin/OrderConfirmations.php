<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\TrafficSource;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Order Confirmations')]
class OrderConfirmations extends Component
{
    use WithPagination;

    /** Every report day / hour is a Dhaka day / hour. */
    public const TZ = 'Asia/Dhaka';

    public const RANGES = [
        'today'      => 'Today',
        'yesterday'  => 'Yesterday',
        '7d'         => 'Last 7 days',
        '30d'        => 'Last 30 days',
        'month'      => 'This month',
        'last_month' => 'Last month',
        'year'       => 'This year',
        'last_year'  => 'Last year',
        'all'        => 'All time',
    ];

    public const GROUPS = [
        'day'   => 'Daily',
        'week'  => 'Weekly',
        'month' => 'Monthly',
        'year'  => 'Yearly',
    ];

    /** Outcome = what the order's CURRENT status says about the confirmation. */
    public const OUTCOMES = [
        'delivered' => ['delivered'],
        'returned'  => ['returning', 'returned'],
        'cancelled' => ['cancelled', 'lost'],
        'active'    => ['pending', 'scheduled', 'on_hold', 'processing', 'shipped', 'assigned_for_delivery'],
    ];

    public const COURIERS = ['steadfast', 'pathao', 'redx', 'carrybee', 'direct'];

    public const CHANNELS = [
        'online_store'  => 'Online Store',
        'facebook_shop' => 'Facebook Shop',
        'manual'        => 'Manual Order',
    ];

    private const WAIT_SQL = 'coalesce(sum(GREATEST(TIMESTAMPDIFF(MINUTE, created_at, confirmed_at), 0)), 0)';

    private const MATRIX_MAX_BUCKETS = 31;
    private const FILL_MAX_BUCKETS   = 400;
    private const PER_PAGE           = 25;

    // ── Period ───────────────────────────────────────────────────────────────
    #[Url(as: 'range', except: 'month', history: true)]
    public string $range = 'month';

    #[Url(as: 'from', except: '', history: true)]
    public string $dateFrom = '';

    #[Url(as: 'to', except: '', history: true)]
    public string $dateTo = '';

    #[Url(as: 'by', except: 'day', history: true)]
    public string $group = 'day';

    // ── Filters ──────────────────────────────────────────────────────────────
    #[Url(as: 'staff', except: '', history: true)]
    public string $staffId = '';

    #[Url(as: 'was', except: '', history: true)]
    public string $fromStatus = '';

    #[Url(as: 'outcome', except: '', history: true)]
    public string $outcome = '';

    #[Url(as: 'courier', except: '', history: true)]
    public string $courierFilter = '';

    #[Url(as: 'method', except: '', history: true)]
    public string $paymentMethod = '';

    #[Url(as: 'channel', except: '', history: true)]
    public string $channel = '';

    #[Url(as: 'source', except: '', history: true)]
    public string $source = '';

    #[Url(as: 'zone', except: '', history: true)]
    public string $zone = '';

    #[Url(as: 'min', except: '', history: true)]
    public string $minAmount = '';

    #[Url(as: 'max', except: '', history: true)]
    public string $maxAmount = '';

    #[Url(as: 'q', except: '', history: true)]
    public string $search = '';

    /** @var array{0: string, 1: string}|null */
    private ?array $datesCache = null;

    // ---------------------------------------------------------------
    // Livewire hooks / actions
    // ---------------------------------------------------------------

    public function updated($name): void
    {
        if ($name === 'page' || str_starts_with((string) $name, 'paginators')) {
            return;
        }

        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->range = 'custom';
    }

    public function updatedDateTo(): void
    {
        $this->range = 'custom';
    }

    public function setRange(string $preset): void
    {
        if (! array_key_exists($preset, self::RANGES)) {
            return;
        }

        $this->range    = $preset;
        $this->dateFrom = '';
        $this->dateTo   = '';
        $this->resetPage();
    }

    public function setGroup(string $group): void
    {
        if (! array_key_exists($group, self::GROUPS)) {
            return;
        }

        $this->group = $group;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'staffId', 'fromStatus', 'outcome', 'courierFilter', 'paymentMethod',
            'channel', 'source', 'zone', 'minAmount', 'maxAmount', 'search',
        ]);
        $this->resetPage();
    }

    // ---------------------------------------------------------------
    // Date range + grouping helpers
    // ---------------------------------------------------------------

    private function groupKey(): string
    {
        return array_key_exists($this->group, self::GROUPS) ? $this->group : 'day';
    }

    /**
     * Concrete inclusive Dhaka dates (Y-m-d) for the selected range.
     *
     * @return array{0: string, 1: string}
     */
    private function rangeDates(): array
    {
        if ($this->datesCache !== null) {
            return $this->datesCache;
        }

        $today = now(self::TZ)->startOfDay();

        $dates = match ($this->range) {
            'today'      => [$today->toDateString(), $today->toDateString()],
            'yesterday'  => [$today->copy()->subDay()->toDateString(), $today->copy()->subDay()->toDateString()],
            '7d'         => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
            '30d'        => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
            'month'      => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
            'last_month' => [
                $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'year'       => [$today->copy()->startOfYear()->toDateString(), $today->toDateString()],
            'last_year'  => [
                $today->copy()->subYear()->startOfYear()->toDateString(),
                $today->copy()->subYear()->endOfYear()->toDateString(),
            ],
            'all'        => [$this->firstConfirmationDate($today), $today->toDateString()],
            default      => $this->customDates($today),
        };

        return $this->datesCache = $dates;
    }

    /** @return array{0: string, 1: string} */
    private function customDates(Carbon $today): array
    {
        $from = Order::cleanDate($this->dateFrom);
        $to   = Order::cleanDate($this->dateTo);

        $from = $from ?: ($to ?: $today->toDateString());
        $to   = $to ?: $today->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function firstConfirmationDate(Carbon $today): string
    {
        $first = Order::whereNotNull('confirmed_at')->min('confirmed_at');

        if (! $first) {
            return $today->toDateString();
        }

        return Carbon::parse($first, config('app.timezone'))->setTimezone(self::TZ)->toDateString();
    }

    /** confirmed_at converted to Dhaka time, as a SQL expression (fixed offsets, no timezone tables needed). */
    private function localSql(): string
    {
        $app = now(config('app.timezone'))->format('P'); // e.g. +00:00

        return "CONVERT_TZ(confirmed_at, '{$app}', '+06:00')";
    }

    private function bucketSql(): string
    {
        $l = $this->localSql();

        return match ($this->groupKey()) {
            'week'  => "DATE_FORMAT({$l}, '%x-W%v')",
            'month' => "DATE_FORMAT({$l}, '%Y-%m')",
            'year'  => "DATE_FORMAT({$l}, '%Y')",
            default => "DATE({$l})",
        };
    }

    private function keyFor(Carbon $date): string
    {
        return match ($this->groupKey()) {
            'week'  => $date->format('o-\WW'),
            'month' => $date->format('Y-m'),
            'year'  => $date->format('Y'),
            default => $date->format('Y-m-d'),
        };
    }

    /**
     * Every period key in the selected range (so days with zero confirmations show up).
     * Null when the range would create too many rows.
     *
     * @return array<int, string>|null
     */
    private function bucketKeys(): ?array
    {
        [$from, $to] = $this->rangeDates();

        $start  = Carbon::parse($from, self::TZ)->startOfDay();
        $end    = Carbon::parse($to, self::TZ)->startOfDay();
        $group  = $this->groupKey();
        $keys   = [];

        $cursor = match ($group) {
            'week'  => $start->copy()->startOfWeek(),
            'month' => $start->copy()->startOfMonth(),
            'year'  => $start->copy()->startOfYear(),
            default => $start->copy(),
        };

        while ($cursor->lte($end)) {
            $keys[] = $this->keyFor($cursor);

            if (count($keys) > self::FILL_MAX_BUCKETS) {
                return null;
            }

            if ($group === 'week') {
                $cursor->addWeek();
            } elseif ($group === 'month') {
                $cursor->addMonthNoOverflow();
            } elseif ($group === 'year') {
                $cursor->addYear();
            } else {
                $cursor->addDay();
            }
        }

        return $keys;
    }

    public function bucketLabel(string $key): string
    {
        try {
            switch ($this->groupKey()) {
                case 'week':
                    if (preg_match('/^(\d{4})-W(\d{2})$/', $key, $m)) {
                        $start = Carbon::now(self::TZ)->setISODate((int) $m[1], (int) $m[2])->startOfWeek();
                        $end   = $start->copy()->endOfWeek();

                        return "W{$m[2]} · " . $start->format('d M') . ' – ' . $end->format('d M Y');
                    }

                    return $key;

                case 'month':
                    return Carbon::createFromFormat('!Y-m', $key)->format('F Y');

                case 'year':
                    return $key;

                default:
                    return Carbon::createFromFormat('!Y-m-d', $key)->format('D, d M Y');
            }
        } catch (\Throwable $e) {
            return $key;
        }
    }

    public function formatMinutes($minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $minutes = (int) round($minutes);

        if ($minutes < 60) {
            return $minutes . 'm';
        }

        if ($minutes < 1440) {
            return intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'm';
        }

        return intdiv($minutes, 1440) . 'd ' . intdiv($minutes % 1440, 60) . 'h';
    }

    // ---------------------------------------------------------------
    // Base query (every section uses it, so filters never drift)
    // ---------------------------------------------------------------

    /**
     * @param  array{0: ?Carbon, 1: ?Carbon}|null  $bounds  Override the date range (used for the previous period).
     */
    private function base(?array $bounds = null)
    {
        [$start, $end] = $bounds ?? Order::dhakaBounds(...$this->rangeDates());

        $term = trim($this->search);

        return Order::query()
            ->whereNotNull('confirmed_at')
            ->when($start, fn ($q) => $q->where('confirmed_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('confirmed_at', '<=', $end))
            ->when(ctype_digit($this->staffId), fn ($q) => $q->where('confirmed_by', (int) $this->staffId))
            ->when(in_array($this->fromStatus, Order::CONFIRMABLE_FROM, true), fn ($q) => $q->where('confirmed_from', $this->fromStatus))
            ->when(isset(self::OUTCOMES[$this->outcome]), fn ($q) => $q->whereIn('status', self::OUTCOMES[$this->outcome]))
            ->when(in_array($this->courierFilter, self::COURIERS, true), fn ($q) => $this->courierFilter === Order::DELIVERY_DIRECT
                ? $q->where('delivery_method', Order::DELIVERY_DIRECT)
                : $q->where('courier', $this->courierFilter))
            ->when($this->paymentMethod !== '', fn ($q) => $q->where('payment_method', $this->paymentMethod))
            ->when(array_key_exists($this->channel, self::CHANNELS), fn ($q) => $q->where('sales_channel', $this->channel))
            ->when($this->source !== '', fn ($q) => $this->source === 'unknown'
                ? $q->whereNull('traffic_source')
                : $q->where('traffic_source', $this->source))
            ->when(ctype_digit($this->zone), fn ($q) => $q->where('shipping_zone_id', (int) $this->zone))
            ->when(is_numeric($this->minAmount), fn ($q) => $q->where('total', '>=', (float) $this->minAmount))
            ->when(is_numeric($this->maxAmount), fn ($q) => $q->where('total', '<=', (float) $this->maxAmount))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('customer_phone', 'like', "%{$term}%")));
    }

    private function activeFilterCount(): int
    {
        return collect([
            $this->staffId, $this->fromStatus, $this->outcome, $this->courierFilter,
            $this->paymentMethod, $this->channel, $this->source, $this->zone,
            $this->minAmount, $this->maxAmount, trim($this->search),
        ])->filter(fn ($v) => $v !== '' && $v !== null)->count();
    }

    // ---------------------------------------------------------------
    // Aggregation helpers
    // ---------------------------------------------------------------

    private function outcomeOf(string $status): string
    {
        foreach (['delivered', 'returned', 'cancelled'] as $outcome) {
            if (in_array($status, self::OUTCOMES[$outcome], true)) {
                return $outcome;
            }
        }

        return 'active';
    }

    /** @return array<string, int|float> */
    private function blank(): array
    {
        return ['count' => 0, 'delivered' => 0, 'returned' => 0, 'cancelled' => 0, 'active' => 0, 'amount' => 0.0, 'wait' => 0];
    }

    /**
     * @param  array<string, int|float>  $group
     * @return array<string, int|float>
     */
    private function add(array $group, $row): array
    {
        $count = (int) $row->c;

        $group['count']  += $count;
        $group['amount'] += (float) $row->amount;
        $group['wait']   += (int) $row->wait;
        $group[$this->outcomeOf((string) $row->status)] += $count;

        return $group;
    }

    /**
     * @param  array<string, int|float>  $group
     * @return array<string, int|float|null>
     */
    private function finish(array $group): array
    {
        $done = $group['delivered'] + $group['returned'] + $group['cancelled'];

        $group['success_pct'] = $done > 0 ? round($group['delivered'] / $done * 100, 1) : null;
        $group['rto_pct']     = $done > 0 ? round($group['returned'] / $done * 100, 1) : null;
        $group['avg_wait']    = $group['count'] > 0 ? $group['wait'] / $group['count'] : null;

        return $group;
    }

    // ---------------------------------------------------------------
    // Report sections
    // ---------------------------------------------------------------

    /** @return array<int, array<string, mixed>> Newest period first. */
    private function trendRows(): array
    {
        $rows = $this->base()->toBase()
            ->selectRaw($this->bucketSql() . ' as bucket, status, count(*) as c, coalesce(sum(total), 0) as amount, ' . self::WAIT_SQL . ' as wait')
            ->groupBy('bucket', 'status')
            ->get();

        $grouped = [];

        foreach ($this->bucketKeys() ?? [] as $key) {
            $grouped[$key] = $this->blank();
        }

        foreach ($rows as $row) {
            $key           = (string) $row->bucket;
            $grouped[$key] = $this->add($grouped[$key] ?? $this->blank(), $row);
        }

        krsort($grouped);

        $list = [];

        foreach ($grouped as $key => $group) {
            $list[] = ['key' => (string) $key, 'label' => $this->bucketLabel((string) $key)] + $this->finish($group);
        }

        return $list;
    }

    /** @return array<int, array<string, mixed>> Highest count first. */
    private function staffRows(): array
    {
        $rows = $this->base()->toBase()
            ->selectRaw('confirmed_by, status, count(*) as c, coalesce(sum(total), 0) as amount, ' . self::WAIT_SQL . ' as wait')
            ->groupBy('confirmed_by', 'status')
            ->get();

        $dayRows = $this->base()->toBase()
            ->selectRaw('confirmed_by, count(distinct DATE(' . $this->localSql() . ')) as days')
            ->groupBy('confirmed_by')
            ->get();

        $days = [];

        foreach ($dayRows as $row) {
            $days[(int) ($row->confirmed_by ?? 0)] = (int) $row->days;
        }

        $grouped = [];

        foreach ($rows as $row) {
            $id           = (int) ($row->confirmed_by ?? 0);
            $grouped[$id] = $this->add($grouped[$id] ?? $this->blank(), $row);
        }

        $names = User::whereIn('id', array_filter(array_keys($grouped)))->pluck('name', 'id');

        $list = [];

        foreach ($grouped as $id => $group) {
            $row = $this->finish($group);

            $row['id']      = (int) $id;
            $row['name']    = $id ? ($names[$id] ?? 'Unknown user') : 'Removed user';
            $row['days']    = $days[$id] ?? 0;
            $row['per_day'] = $row['days'] > 0 ? round($row['count'] / $row['days'], 1) : null;

            $list[] = $row;
        }

        usort($list, fn ($a, $b) => $b['count'] <=> $a['count']);

        return $list;
    }

    /**
     * @param  array<int, array<string, mixed>>  $staff
     * @return array<string, mixed>
     */
    private function totals(array $staff): array
    {
        $totals = $this->blank();

        foreach ($staff as $row) {
            foreach (array_keys($totals) as $key) {
                $totals[$key] += $row[$key];
            }
        }

        return $this->finish($totals);
    }

    /**
     * Staff × period grid. Hidden when there are too many periods to read.
     *
     * @param  array<int, array<string, mixed>>  $trend
     * @param  array<int, array<string, mixed>>  $staff
     * @return array<string, mixed>|null
     */
    private function matrix(array $trend, array $staff): ?array
    {
        $keys = array_reverse(array_column($trend, 'key'));

        if (count($keys) < 1 || count($keys) > self::MATRIX_MAX_BUCKETS || empty($staff)) {
            return null;
        }

        $rows = $this->base()->toBase()
            ->selectRaw('confirmed_by, ' . $this->bucketSql() . ' as bucket, count(*) as c')
            ->groupBy('confirmed_by', 'bucket')
            ->get();

        $cells = [];

        foreach ($rows as $row) {
            $cells[(int) ($row->confirmed_by ?? 0)][(string) $row->bucket] = (int) $row->c;
        }

        return ['keys' => $keys, 'cells' => $cells];
    }

    /** @return array<int, array<string, mixed>> */
    private function fromStatusRows(): array
    {
        $rows = $this->base()->toBase()
            ->selectRaw('confirmed_from, status, count(*) as c, coalesce(sum(total), 0) as amount, ' . self::WAIT_SQL . ' as wait')
            ->groupBy('confirmed_from', 'status')
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $key           = (string) ($row->confirmed_from ?? '');
            $grouped[$key] = $this->add($grouped[$key] ?? $this->blank(), $row);
        }

        $list = [];

        foreach ($grouped as $key => $group) {
            $list[] = [
                'key'   => (string) $key,
                'label' => $key === '' ? 'Unknown' : (Order::STATUS_META[$key]['label'] ?? ucfirst(str_replace('_', ' ', (string) $key))),
            ] + $this->finish($group);
        }

        usort($list, fn ($a, $b) => $b['count'] <=> $a['count']);

        return $list;
    }

    /** @return array<int, int> 24 slots, Dhaka hour => confirmations. */
    private function hourRows(): array
    {
        $hours = array_fill(0, 24, 0);

        $rows = $this->base()->toBase()
            ->selectRaw('HOUR(' . $this->localSql() . ') as h, count(*) as c')
            ->groupBy('h')
            ->get();

        foreach ($rows as $row) {
            $hours[(int) $row->h] = (int) $row->c;
        }

        return $hours;
    }

    /**
     * Count and value of the previous period of the same length (not for "All time").
     *
     * @return array<string, mixed>|null
     */
    private function previousPeriod(int $currentCount): ?array
    {
        if ($this->range === 'all') {
            return null;
        }

        [$from, $to] = $this->rangeDates();

        $start = Carbon::parse($from, self::TZ)->startOfDay();
        $end   = Carbon::parse($to, self::TZ)->startOfDay();
        $days  = (int) $start->diffInDays($end) + 1;

        $prevEnd   = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1);

        $row = $this->base(Order::dhakaBounds($prevStart->toDateString(), $prevEnd->toDateString()))
            ->toBase()
            ->selectRaw('count(*) as c, coalesce(sum(total), 0) as amount')
            ->first();

        $prev = (int) ($row->c ?? 0);

        return [
            'count'     => $prev,
            'amount'    => (float) ($row->amount ?? 0),
            'delta_pct' => $prev > 0 ? round(($currentCount - $prev) / $prev * 100, 1) : null,
            'label'     => $prevStart->format('d M') . ' – ' . $prevEnd->format('d M Y'),
        ];
    }

    private function daysInRange(): int
    {
        [$from, $to] = $this->rangeDates();

        return (int) Carbon::parse($from, self::TZ)->startOfDay()->diffInDays(Carbon::parse($to, self::TZ)->startOfDay()) + 1;
    }

    // ---------------------------------------------------------------
    // CSV exports (respect every filter)
    // ---------------------------------------------------------------

    /** Stops spreadsheet formula injection (cells starting with = + - @). */
    private function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    public function exportSummary()
    {
        [$from, $to] = $this->rangeDates();

        $trend = $this->trendRows();
        $staff = $this->staffRows();
        $label = self::GROUPS[$this->groupKey()];

        $fileName = "confirmations-summary-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($trend, $staff, $label, $from, $to) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ["{$label} report", "{$from} to {$to} (Dhaka time)"]);
            fputcsv($handle, ['Period', 'Confirmed', 'Delivered', 'Returned', 'Cancelled', 'In Progress', 'Success %', 'RTO %', 'Avg Confirm Time (min)', 'Value']);

            foreach (array_reverse($trend) as $row) {
                fputcsv($handle, [
                    $row['label'], $row['count'], $row['delivered'], $row['returned'], $row['cancelled'], $row['active'],
                    $row['success_pct'], $row['rto_pct'],
                    $row['avg_wait'] !== null ? round($row['avg_wait']) : '',
                    number_format($row['amount'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Staff report']);
            fputcsv($handle, ['Staff', 'Confirmed', 'Delivered', 'Returned', 'Cancelled', 'In Progress', 'Success %', 'RTO %', 'Avg Confirm Time (min)', 'Active Days', 'Avg Per Active Day', 'Value']);

            foreach ($staff as $row) {
                fputcsv($handle, array_map(fn ($v) => $this->csvSafe($v), [
                    $row['name'], $row['count'], $row['delivered'], $row['returned'], $row['cancelled'], $row['active'],
                    $row['success_pct'], $row['rto_pct'],
                    $row['avg_wait'] !== null ? round($row['avg_wait']) : '',
                    $row['days'], $row['per_day'],
                    number_format($row['amount'], 2, '.', ''),
                ]));
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    public function exportDetails()
    {
        [$from, $to] = $this->rangeDates();

        $query    = $this->base()->with('confirmedBy:id,name');
        $fileName = "confirmed-orders-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Invoice No', 'Customer', 'Phone', 'Confirmed By', 'Confirmed At (Dhaka)', 'Confirmed From',
                'Minutes To Confirm', 'Current Status', 'Payment Method', 'Courier', 'Source', 'Amount',
            ]);

            $query->orderBy('id')->chunkById(500, function ($orders) use ($handle) {
                foreach ($orders as $order) {
                    $wait = max(0, intdiv($order->confirmed_at->getTimestamp() - $order->created_at->getTimestamp(), 60));

                    $row = [
                        $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT),
                        $order->customer_name,
                        $order->customer_phone,
                        $order->confirmedBy?->name ?? 'Unknown',
                        $order->confirmed_at->copy()->timezone(self::TZ)->format('Y-m-d H:i:s'),
                        Order::STATUS_META[$order->confirmed_from]['label'] ?? $order->confirmed_from,
                        $wait,
                        $order->status,
                        $order->payment_method,
                        $order->courier ?: ($order->isDirectDelivery() ? 'direct' : ''),
                        TrafficSource::label($order->traffic_source),
                        number_format((float) $order->total, 2, '.', ''),
                    ];

                    fputcsv($handle, array_map(fn ($v) => $this->csvSafe($v), $row));
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        [$from, $to] = $this->rangeDates();

        $trend  = $this->trendRows();
        $staff  = $this->staffRows();
        $totals = $this->totals($staff);
        $hours  = $this->hourRows();

        $days = $this->daysInRange();

        $totals['avg_per_day'] = $days > 0 ? round($totals['count'] / $days, 1) : null;

        $details = $this->base()
            ->with('confirmedBy:id,name')
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.order-confirmations', [
            'from'           => $from,
            'to'             => $to,
            'days'           => $days,
            'ranges'         => self::RANGES,
            'groups'         => self::GROUPS,
            'groupLabel'     => self::GROUPS[$this->groupKey()],
            'activeFilters'  => $this->activeFilterCount(),
            'trend'          => $trend,
            'trendMax'       => max(1, ...array_column($trend, 'count') ?: [0]),
            'staff'          => $staff,
            'totals'         => $totals,
            'previous'       => $this->previousPeriod((int) $totals['count']),
            'matrix'         => $this->matrix($trend, $staff),
            'matrixMax'      => self::MATRIX_MAX_BUCKETS,
            'fromStatusRows' => $this->fromStatusRows(),
            'hours'          => $hours,
            'hoursMax'       => max(1, ...$hours),
            'peakHour'       => array_sum($hours) > 0 ? array_search(max($hours), $hours, true) : null,
            'details'        => $details,
            'outcomes'       => ['delivered' => 'Delivered', 'returned' => 'Returned / RTO', 'cancelled' => 'Cancelled / Lost', 'active' => 'Still in progress'],
            'channels'       => self::CHANNELS,
            'couriers'       => self::COURIERS,
            'sources'        => TrafficSource::SOURCES,
            'staffOptions'   => User::whereIn('id', Order::query()->whereNotNull('confirmed_by')->select('confirmed_by'))
                ->orderBy('name')->get(['id', 'name']),
            'methodOptions'  => Order::whereNotNull('payment_method')->distinct()->orderBy('payment_method')->pluck('payment_method'),
            'zoneOptions'    => ShippingZone::orderBy('name')->get(['id', 'name']),
        ]);
    }
}

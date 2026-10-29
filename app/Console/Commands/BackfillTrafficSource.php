<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\TrafficSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillTrafficSource extends Command
{
    protected $signature   = 'orders:backfill-traffic-source {--dry-run : Show the result without saving}';
    protected $description = 'Guess the traffic source of old orders from landing_url, ttclid, fbc and user agent.';

    public function handle(): int
    {
        $dry     = (bool) $this->option('dry-run');
        $tally   = [];
        $skipped = 0;

        Order::whereNull('traffic_source')->chunkById(500, function ($orders) use ($dry, &$tally, &$skipped) {
            foreach ($orders as $order) {
                $columns = $this->resolve($order);

                if (! $columns) {
                    $skipped++;
                    continue;
                }

                $tally[$columns['traffic_source']] = ($tally[$columns['traffic_source']] ?? 0) + 1;

                if (! $dry) {
                    // Query builder on purpose: no model events, so the Activity Log is not flooded.
                    DB::table('orders')->where('id', $order->id)->update($columns);
                }
            }
        });

        ksort($tally);

        foreach ($tally as $key => $count) {
            $this->line(str_pad(TrafficSource::label($key), 28) . $count);
        }

        $this->info(($dry ? '[dry run] ' : '') . 'Done. Left as "Unknown" (no evidence): ' . $skipped);

        return self::SUCCESS;
    }

    private function resolve(Order $order): ?array
    {
        if ($order->sales_channel === 'manual') {
            return ['traffic_source' => 'manual_other'];
        }

        $touch = TrafficSource::touchFromUrl($order->landing_url, (string) $order->user_agent);

        $source = null;

        if (TrafficSource::rank($touch) === 2) {
            $source = $touch['source'];
        } elseif ($order->ttclid) {
            $source = 'tiktok_ads';
        } elseif ($order->fbc) {
            $source = 'facebook_ads';
        } elseif (TrafficSource::rank($touch) === 1) {
            $source = $touch['source'];
        }

        if (! $source) {
            return null;
        }

        return [
            'traffic_source' => $source,
            'utm_source'     => $touch['utm_source'] ?? null,
            'utm_medium'     => $touch['utm_medium'] ?? null,
            'utm_campaign'   => $touch['utm_campaign'] ?? null,
            'utm_term'       => $touch['utm_term'] ?? null,
            'utm_content'    => $touch['utm_content'] ?? null,
            'utm_id'         => $touch['utm_id'] ?? null,
            'fbclid'         => $touch['fbclid'] ?? null,
            'gclid'          => $touch['gclid'] ?? null,
        ];
    }
}

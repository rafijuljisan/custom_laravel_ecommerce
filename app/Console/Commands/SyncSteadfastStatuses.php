<?php

namespace App\Console\Commands;

use App\Exceptions\CourierBookingException;
use App\Models\Order;
use App\Services\CourierBookingService;
use App\Services\CourierService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSteadfastStatuses extends Command
{
    protected $signature = 'steadfast:sync-status {--limit=100 : Maximum orders to check per run}';

    protected $description = 'Sync booked Steadfast orders still in Processing (moves them to Shipped once Steadfast reports pending).';

    public function handle(CourierBookingService $booking, CourierService $courier): int
    {
        if (! $courier->steadfast()->isConfigured()) {
            $this->warn('Steadfast is not configured. Nothing to sync.');

            return self::SUCCESS;
        }

        $limit   = max(1, (int) $this->option('limit'));
        $checked = 0;
        $changed = 0;
        $failed  = 0;

        Order::query()
            ->where('courier', 'steadfast')
            ->whereNotNull('consignment_id')
            ->where('status', 'processing')
            ->where('created_at', '>=', now()->subDays(30))
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (Order $order) use ($booking, &$checked, &$changed, &$failed) {
                $checked++;

                try {
                    $result = $booking->sync($order);

                    if ($result['order_status_changed_to']) {
                        $changed++;
                    }
                } catch (CourierBookingException $e) {
                    $failed++;
                    Log::warning('steadfast:sync-status skipped order ' . $order->id . ' — ' . $e->getMessage());
                } catch (\Throwable $e) {
                    $failed++;
                    Log::warning('steadfast:sync-status failed for order ' . $order->id . ' — ' . $e->getMessage());
                }

                // Be gentle with Steadfast's rate limits.
                usleep(250000);
            });

        $this->info("Checked {$checked} order(s): {$changed} moved, {$failed} failed/skipped.");

        return self::SUCCESS;
    }
}

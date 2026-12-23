<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\PathaoService;
use App\Services\PathaoStatusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncPathaoStatuses extends Command
{
    private const MAX_FAILURES_IN_A_ROW = 3;

    protected $signature = 'pathao:sync-status {--limit=100 : Maximum orders to check per run}';

    protected $description = 'Sync open Pathao orders, as a backup for missed webhooks.';

    public function handle(PathaoService $pathao, PathaoStatusService $statuses): int
    {
        if (! $pathao->isConfigured()) {
            $this->warn('Pathao is not configured. Nothing to sync.');

            return self::SUCCESS;
        }

        $orders = Order::query()
            ->where('courier', 'pathao')
            ->whereNotNull('consignment_id')
            ->whereIn('status', Order::COURIER_MUTABLE_STATUSES)
            ->where('created_at', '>=', now()->subDays(30))
            ->inRandomOrder()
            ->limit(max(1, (int) $this->option('limit')))
            ->get();

        $checked = $changed = $failed = $failuresInARow = 0;

        foreach ($orders as $order) {
            $checked++;

            try {
                $info   = $pathao->orderInfo($order->consignment_id);
                $status = (string) ($info['order_status_slug'] ?? $info['order_status'] ?? '');

                if ($statuses->apply($order, $status, ['updated_at' => $info['updated_at'] ?? null], 'sync')) {
                    $changed++;
                }

                $failuresInARow = 0;
            } catch (\Throwable $e) {
                $failed++;
                $failuresInARow++;
                Log::warning('pathao:sync-status failed for order ' . $order->id . ' — ' . $e->getMessage());

                if ($failuresInARow >= self::MAX_FAILURES_IN_A_ROW) {
                    $this->error('Stopped after repeated failures. Pathao may be unreachable.');

                    break;
                }
            }

            usleep(300000);
        }

        $this->info("Checked {$checked} order(s): {$changed} moved, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}

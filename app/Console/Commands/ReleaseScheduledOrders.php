<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReleaseScheduledOrders extends Command
{
    protected $signature = 'orders:release-scheduled';

    protected $description = 'Move scheduled orders whose ship date has arrived back into the pending queue.';

    public function handle(): int
    {
        $dueOrderIds = Order::readyToRelease()->pluck('id');

        if ($dueOrderIds->isEmpty()) {
            return self::SUCCESS;
        }

        $released = 0;

        foreach ($dueOrderIds as $orderId) {
            try {
                DB::transaction(function () use ($orderId, &$released) {
                    // Row lock: guards against this command overlapping a slow
                    // previous run, or an admin manually changing the order's
                    // status at the same instant.
                    $order = Order::lockForUpdate()->find($orderId);

                    if (! $order || $order->status !== 'scheduled') {
                        return;
                    }

                    $order->update(['status' => 'pending', 'ship_after' => null]);

                    OrderStatusHistory::create([
                        'order_id'   => $order->id,
                        'status'     => 'pending',
                        'note'       => 'Auto-released from schedule — ship date reached.',
                        'created_at' => now(),
                    ]);

                    $released++;
                });
            } catch (\Throwable $e) {
                Log::error('Failed to auto-release scheduled order', [
                    'order' => $orderId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("{$released} scheduled order(s) released to pending.");

        return self::SUCCESS;
    }
}

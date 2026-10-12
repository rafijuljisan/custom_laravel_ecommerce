<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\SteadfastService;
use Illuminate\Console\Command;

class InspectSteadfastOrder extends Command
{
    protected $signature   = 'steadfast:inspect {order : Order number (e.g. LS2610231233) or order ID}';
    protected $description = 'Dump the raw Steadfast status responses for one order (to look for a tracking link).';

    public function handle(SteadfastService $steadfast): int
    {
        $key = (string) $this->argument('order');

        $order = Order::where('order_number', $key)->first()
            ?? (ctype_digit($key) ? Order::find((int) $key) : null);

        if (! $order) {
            $this->error("Order {$key} not found.");

            return self::FAILURE;
        }

        if ($order->courier !== 'steadfast' || ! $order->consignment_id) {
            $this->error('This order is not booked with Steadfast.');

            return self::FAILURE;
        }

        if (! $steadfast->isConfigured()) {
            $this->error('Steadfast is not configured.');

            return self::FAILURE;
        }

        $result = $steadfast->inspectStatusEndpoints(
            (string) $order->consignment_id,
            (string) $order->order_number,
            (string) $order->tracking_number
        );

        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}

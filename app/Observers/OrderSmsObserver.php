<?php

namespace App\Observers;

use App\Jobs\SendOrderShippedSms;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class OrderSmsObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status') || $order->status !== 'shipped') {
            return;
        }

        try {
            if ((int) Setting::get('sms_auto_shipped', '0')) {
                SendOrderShippedSms::dispatch($order->id)->afterCommit();
            }
        } catch (\Throwable $e) {
            Log::warning('Could not queue shipped SMS: ' . $e->getMessage(), ['order' => $order->id]);
        }
    }
}

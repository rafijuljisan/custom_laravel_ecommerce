<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Services\SmsGatewayService;
use App\Services\SmsTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderShippedSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** No automatic retry: it could send the customer the same SMS twice. */
    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public int $orderId)
    {
    }

    public function handle(SmsGatewayService $gateway, SmsTemplates $templates): void
    {
        $order = Order::find($this->orderId);

        if (! $order
            || ! $gateway->isEnabled()
            || ! (int) Setting::get('sms_auto_shipped', '0')
            || ! in_array($order->status, ['shipped', 'assigned_for_delivery'], true)
            || SmsLog::where('order_id', $order->id)->where('type', SmsLog::TYPE_ORDER_SHIPPED)->exists()) {
            return;
        }

        try {
            $gateway->send(
                phone: (string) $order->customer_phone,
                text: $templates->forOrder($order, 'shipped'),
                type: SmsLog::TYPE_ORDER_SHIPPED,
                orderId: $order->id
            );
        } catch (\Throwable $e) {
            Log::warning('Shipped SMS failed: ' . $e->getMessage(), ['order' => $order->id]);
        }
    }
}

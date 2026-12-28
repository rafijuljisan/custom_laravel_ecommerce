<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;

class SmsTemplates
{
    public const DEFAULTS = [
        'pending'               => 'Hi {name}, we received your order {order}. Total: Tk {total}. - {store}',
        'scheduled'             => 'Hi {name}, your order {order} is scheduled. - {store}',
        'on_hold'               => 'Hi {name}, your order {order} is on hold. We will contact you. - {store}',
        'processing'            => 'Hi {name}, your order {order} is being prepared. - {store}',
        'shipped'               => 'Hi {name}, your order {order} has been shipped. Track: {tracking} - {store}',
        'assigned_for_delivery' => 'Hi {name}, your order {order} is out for delivery. - {store}',
        'delivered'             => 'Hi {name}, your order {order} has been delivered. Thank you! - {store}',
        'returning'             => 'Hi {name}, your order {order} is being returned. - {store}',
        'returned'              => 'Hi {name}, your order {order} has been returned. - {store}',
        'cancelled'             => 'Hi {name}, your order {order} has been cancelled. - {store}',
        'lost'                  => 'Hi {name}, there is a problem with your order {order}. We will contact you. - {store}',
        'otp'                   => '{code} is your {store} login code. It expires in 5 minutes. Do not share it.',
    ];

    public function get(string $key): string
    {
        return trim((string) Setting::get("sms_tpl_{$key}", '')) ?: (self::DEFAULTS[$key] ?? '');
    }

    public function forOrder(Order $order, string $status): string
    {
        return strtr($this->get($status), [
            '{name}'     => (string) $order->customer_name,
            '{order}'    => (string) ($order->order_number ?? $order->id),
            '{total}'    => number_format((float) $order->total, 0),
            '{status}'   => Order::STATUS_META[$status]['label'] ?? $status,
            '{tracking}' => $order->tracking_url ?: route('orders.track', $order->order_number ?? $order->id),
            '{store}'    => $this->store(),
        ]);
    }

    public function otp(string $code): string
    {
        return strtr($this->get('otp'), ['{code}' => $code, '{store}' => $this->store()]);
    }

    private function store(): string
    {
        return (string) (Setting::get('store_name', '') ?: config('app.name'));
    }
}

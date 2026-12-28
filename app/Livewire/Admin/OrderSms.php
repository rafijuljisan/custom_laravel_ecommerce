<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\SmsLog;
use App\Services\SmsGatewayService;
use App\Services\SmsTemplates;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderSms extends Component
{
    #[Locked]
    public ?int $orderId = null;

    public string $template = '';
    public string $message  = '';
    public string $notice   = '';
    public bool   $sent     = false;

    #[On('open-order-sms')]
    public function open(int $orderId): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $order = Order::findOrFail($orderId);

        $this->resetValidation();
        $this->orderId  = $order->id;
        $this->template = $order->status;
        $this->message  = app(SmsTemplates::class)->forOrder($order, $order->status);
        $this->notice   = '';
        $this->sent     = false;
    }

    public function updatedTemplate(string $value): void
    {
        if ($value === 'custom') {
            $this->message = '';
            $this->notice  = '';
            $this->sent    = false;
            $this->resetValidation();

            return;
        }

        if ($this->orderId && array_key_exists($value, Order::STATUS_META)) {
            $this->message = app(SmsTemplates::class)->forOrder(Order::findOrFail($this->orderId), $value);
            $this->sent    = false;
        }
    }

    public function send(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        if (! $this->orderId || $this->sent) {
            return;
        }

        $this->validate(['message' => 'required|string|max:500']);

        $gateway = app(SmsGatewayService::class);
        $key     = 'order-sms:' . auth()->id();

        if (! $gateway->isEnabled()) {
            $this->notice = 'SMS is switched off in Settings.';
            return;
        }

        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->notice = 'Too many messages. Wait a minute.';
            return;
        }

        RateLimiter::hit($key, 60);
        $order = Order::findOrFail($this->orderId);

        try {
            $gateway->send(phone: (string) $order->customer_phone, text: $this->message, type: $this->template === 'custom' ? SmsLog::TYPE_MANUAL : SmsLog::TYPE_ORDER_STATUS, orderId: $order->id);
            $this->sent   = true;
            $this->notice = 'SMS queued. See SMS History for delivery status.';
        } catch (\Throwable $e) {
            $this->notice = $e->getMessage();
        }
    }

    public function close(): void
    {
        $this->reset();
    }

    public function render()
    {
        return view('livewire.admin.order-sms', [
            'order' => $this->orderId ? Order::find($this->orderId) : null,
        ]);
    }
}

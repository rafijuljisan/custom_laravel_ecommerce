<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        // FCM goes before mail so a mail failure can never block the push.
        return ['database', FcmChannel::class, 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'order_id'      => $this->order->id,
            'order_number'  => $this->order->order_number,
            'customer_name' => $this->order->customer_name,
            'total'         => $this->order->total,
            'message'       => "New order #{$this->order->order_number} from {$this->order->customer_name}",
            'type'          => 'new_order',
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => "New order #{$this->order->order_number}",
            'body'  => "{$this->order->customer_name} · ৳" . number_format((float) $this->order->total, 0),
            'data'  => [
                'type'     => 'new_order',
                'order_id' => $this->order->id,
            ],
        ];
    }

    public function toMail(object $notifiable): \Illuminate\Notifications\Messages\MailMessage
    {
        $orderUrl = route('admin.orders.show', $this->order->id);

        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject("New Order Received – #{$this->order->order_number}")
            ->greeting('New order received!')
            ->line("A new order has just been placed by **{$this->order->customer_name}**.")
            ->line("**Order Number:** #{$this->order->order_number}")
            ->line("**Total:** ৳" . number_format($this->order->total, 2))
            ->action('View Order', $orderUrl)
            ->line('Please process this order as soon as possible.');
    }
}

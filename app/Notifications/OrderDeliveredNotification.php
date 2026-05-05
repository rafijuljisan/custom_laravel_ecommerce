<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderDeliveredNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $trackUrl = route('orders.track', $this->order->order_number);

        return (new MailMessage)
            ->subject("Order Delivered – #{$this->order->order_number}")
            ->greeting("Hello {$this->order->customer_name}!")
            ->line("Your order has been delivered. We hope you love your purchase!")
            ->line("**Order Number:** #{$this->order->order_number}")
            ->action('View Order Details', $trackUrl)
            ->line('Thank you for choosing us. We hope to see you again!');
    }
}

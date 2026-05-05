<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderShippedNotification extends Notification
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
            ->subject("Your Order Has Shipped – #{$this->order->order_number}")
            ->greeting("Great news, {$this->order->customer_name}!")
            ->line("Your order is on its way to you.")
            ->line("**Order Number:** #{$this->order->order_number}")
            ->line("**Shipping To:** {$this->order->shipping_address}, {$this->order->city}")
            ->action('Track Your Order', $trackUrl)
            ->line('Thank you for shopping with us!');
    }
}

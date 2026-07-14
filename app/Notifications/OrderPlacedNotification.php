<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderPlacedNotification extends Notification implements ShouldQueue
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
            ->subject("Order Confirmed – #{$this->order->order_number}")
            ->greeting("Hi {$this->order->customer_name}!")
            ->line("Thank you for your order. We've received it and will start processing soon.")
            ->line("**Order Number:** #{$this->order->order_number}")
            ->line("**Total:** ৳" . number_format($this->order->total, 2))
            ->action('Track Your Order', $trackUrl)
            ->line('We will notify you when your order ships.');
    }
}

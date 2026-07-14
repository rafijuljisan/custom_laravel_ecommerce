<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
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

<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * A new Steadfast tracking message / rider note for an order.
 * Bell + push only (same channels as ReturnRequestNotification).
 */
class CourierNoteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public string $note,
        public bool $isRiderNote = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    private function headline(): string
    {
        return $this->isRiderNote ? 'Rider note' : 'Courier update';
    }

    public function toDatabase(object $notifiable): array
    {
        $number = $this->order->order_number ?? $this->order->id;

        return [
            'order_id'      => $this->order->id,
            'order_number'  => $this->order->order_number,
            'customer_name' => $this->order->customer_name,
            'message'       => $this->headline() . " on order #{$number} ({$this->order->customer_name})",
            'excerpt'       => Str::limit($this->note, 200, '…'),
            'type'          => 'courier_note',
        ];
    }

    public function toFcm(object $notifiable): array
    {
        $number = $this->order->order_number ?? $this->order->id;

        return [
            'title' => $this->headline() . " · #{$number}",
            'body'  => Str::limit($this->note, 120, '…'),
            'data'  => [
                'type'     => 'courier_note',
                'order_id' => $this->order->id,
            ],
        ];
    }
}

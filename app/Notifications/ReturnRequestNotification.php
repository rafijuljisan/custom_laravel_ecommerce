<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReturnRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param array{id: int|string|null, status: string, reason: ?string} $returnRequest
     */
    public function __construct(public Order $order, public array $returnRequest) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    private function status(): string
    {
        return strtolower((string) ($this->returnRequest['status'] ?? ''));
    }

    private function headline(): string
    {
        return match ($this->status()) {
            'pending'    => 'Return requested',
            'approved'   => 'Return approved',
            'processing' => 'Return in progress',
            'completed'  => 'Return completed',
            'cancelled'  => 'Return cancelled',
            default      => 'Return request updated',
        };
    }

    public function toDatabase(object $notifiable): array
    {
        $number = $this->order->order_number ?? $this->order->id;

        return [
            'order_id'          => $this->order->id,
            'order_number'      => $this->order->order_number,
            'customer_name'     => $this->order->customer_name,
            'return_request_id' => $this->returnRequest['id'] ?? null,
            'return_status'     => $this->status(),
            'message'           => $this->headline() . " for order #{$number} ({$this->order->customer_name})",
            'excerpt'           => ($reason = trim((string) ($this->returnRequest['reason'] ?? ''))) !== ''
                ? \Illuminate\Support\Str::limit($reason, 200, '…')
                : null,
            'type'              => 'return_request',
        ];
    }

    public function toFcm(object $notifiable): array
    {
        $number = $this->order->order_number ?? $this->order->id;
        $reason = trim((string) ($this->returnRequest['reason'] ?? ''));

        return [
            'title' => $this->headline() . " · #{$number}",
            'body'  => $this->order->customer_name . ($reason !== '' ? ' · ' . mb_substr($reason, 0, 80) : ''),
            'data'  => [
                'type'     => 'return_request',
                'order_id' => $this->order->id,
            ],
        ];
    }
}

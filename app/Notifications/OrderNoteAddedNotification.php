<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderNoteAddedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Only scalars are stored on purpose, so the queued payload never
     * depends on a model that may have changed or been deleted by the
     * time the job runs.
     */
    public function __construct(
        public int $orderId,
        public string $orderNumber,
        public int $noteId,
        public string $authorName,
        public string $excerpt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'order_id'     => $this->orderId,
            'order_number' => $this->orderNumber,
            'note_id'      => $this->noteId,
            'author_name'  => $this->authorName,
            'excerpt'      => $this->excerpt,
            'message'      => "{$this->authorName} added a note on order #{$this->orderNumber}",
            'type'         => 'order_note',
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => "Note on order #{$this->orderNumber}",
            'body'  => "{$this->authorName}: {$this->excerpt}",
            'data'  => [
                'type'     => 'order_note',
                'order_id' => $this->orderId,
                'note_id'  => $this->noteId,
            ],
        ];
    }
}

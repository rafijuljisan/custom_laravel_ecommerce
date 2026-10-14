<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Team chat alert.
 *  - kind "mention": bell + push (the bell entry links to the conversation when $canOpen)
 *  - kind "direct" / "group": push only (chat shows its own unread badge)
 */
class ChatMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $conversationId,
        public int $messageId,
        public string $senderName,
        public string $groupLabel,
        public string $excerpt,
        public string $kind,
        public bool $canOpen = true,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->kind === 'mention'
            ? ['database', FcmChannel::class]
            : [FcmChannel::class];
    }

    private function title(): string
    {
        return match ($this->kind) {
            'mention' => $this->senderName . ' mentioned you' . ($this->groupLabel !== '' ? ' · ' . $this->groupLabel : ''),
            'group'   => $this->senderName . ' · ' . $this->groupLabel,
            default   => $this->senderName,
        };
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'            => 'chat_mention',
            'conversation_id' => $this->canOpen ? $this->conversationId : null,
            'message_id'      => $this->messageId,
            'sender_name'     => $this->senderName,
            'message'         => $this->senderName . ' mentioned you' . ($this->groupLabel !== '' ? " in {$this->groupLabel}" : ''),
            'excerpt'         => Str::limit($this->excerpt, 200, '…'),
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body'  => Str::limit($this->excerpt, 120, '…'),
            'data'  => [
                'type'            => 'chat_' . $this->kind,
                'conversation_id' => $this->canOpen ? $this->conversationId : 0,
                'message_id'      => $this->messageId,
            ],
        ];
    }
}

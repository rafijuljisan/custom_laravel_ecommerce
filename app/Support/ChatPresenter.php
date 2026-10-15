<?php

namespace App\Support;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Models\Order;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Support\Collection;

/**
 * Turns chat models into the JSON shapes consumed by the mobile app.
 * All business rules stay in ChatService; this class only formats output.
 */
class ChatPresenter
{
    public function __construct(private ChatService $chat)
    {
    }

    /**
     * One row of the conversation list. Expects the attributes added by
     * ChatService::conversationsFor() (unread_count, is_muted).
     */
    public function conversation(ChatConversation $conversation, int $meId): array
    {
        $name   = $this->chat->conversationName($conversation, $meId);
        $latest = $conversation->latestMessage;

        return [
            'id'              => (int) $conversation->id,
            'type'            => (string) $conversation->type,
            'is_group'        => $conversation->isGroup(),
            'name'            => $name,
            'initials'        => $this->chat->initials($name),
            'members_count'   => $conversation->participants->count(),
            'unread_count'    => (int) ($conversation->unread_count ?? 0),
            'is_muted'        => (bool) ($conversation->is_muted ?? false),
            'preview'         => $this->chat->preview($latest, $conversation, $meId),
            'last_message_at' => ($latest?->created_at ?? $conversation->last_message_at)?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, ChatMessage>  $messages  oldest -> newest, with user + attachments loaded
     * @return array<int, array<string, mixed>>
     */
    public function messages(Collection $messages, User $me): array
    {
        $orders = collect();

        if ($me->can('orders.view')) {
            $orderIds = $messages
                ->reject(fn ($m) => $m->trashed())
                ->flatMap(fn ($m) => $this->chat->segments((string) $m->body))
                ->where('type', 'order')
                ->pluck('id')
                ->unique()
                ->values();

            if ($orderIds->isNotEmpty()) {
                $orders = Order::whereIn('id', $orderIds)
                    ->get(['id', 'order_number', 'customer_name', 'status'])
                    ->keyBy('id');
            }
        }

        return $messages->map(fn ($m) => $this->message($m, $me, $orders))->values()->all();
    }

    private function message(ChatMessage $message, User $me, Collection $orders): array
    {
        $deleted = $message->trashed();
        $mine    = (int) $message->user_id === (int) $me->id;

        $segments = [];

        if (! $deleted) {
            foreach ($this->chat->segments((string) $message->body) as $segment) {
                if ($segment['type'] === 'user') {
                    $segments[] = [
                        'type'  => 'user',
                        'id'    => (int) $segment['id'],
                        'label' => (string) $segment['label'],
                        'is_me' => (int) $segment['id'] === (int) $me->id,
                    ];
                } elseif ($segment['type'] === 'order') {
                    $order = $orders->get($segment['id']);

                    $segments[] = [
                        'type'          => 'order',
                        'id'            => (int) $segment['id'],
                        'label'         => (string) $segment['label'],
                        'linkable'      => $order !== null,
                        'status_label'  => $order ? ucfirst(str_replace('_', ' ', (string) $order->status)) : null,
                        'customer_name' => $order?->customer_name,
                    ];
                } else {
                    $segments[] = ['type' => 'text', 'value' => (string) $segment['value']];
                }
            }
        }

        $attachments = $deleted
            ? []
            : $message->attachments->map(fn ($a) => [
                'id'       => (int) $a->id,
                'name'     => (string) $a->original_name,
                'mime'     => (string) $a->mime,
                'size'     => (int) $a->size,
                'is_image' => $a->isImage(),
            ])->values()->all();

        $edit = ($mine && ! $deleted) ? $this->chat->decodeForEdit((string) $message->body) : null;

        return [
            'id'          => (int) $message->id,
            'user_id'     => $message->user_id ? (int) $message->user_id : null,
            'sender_name' => $message->user->name ?? 'Deleted user',
            'is_mine'     => $mine,
            'is_deleted'  => $deleted,
            'edited'      => $message->edited_at !== null && ! $deleted,
            'segments'    => $segments,
            'attachments' => $attachments,
            'edit'        => $edit,
            'created_at'  => $message->created_at?->toIso8601String(),
        ];
    }
}

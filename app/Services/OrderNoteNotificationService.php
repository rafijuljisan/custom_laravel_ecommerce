<?php

namespace App\Services;

use App\Models\OrderNote;
use App\Models\User;
use App\Notifications\OrderNoteAddedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Notifies staff when a MANUAL internal note is posted on an order.
 *
 * Call this explicitly from the code path that handles a human-written note.
 * Do NOT call it for automatic audit notes (e.g. "Items edited by ...").
 */
class OrderNoteNotificationService
{
    private const PERMISSION = 'orders.notes';

    public function notifyNoteAdded(OrderNote $note): void
    {
        // A notification problem must never break posting the note itself.
        try {
            $note->loadMissing(['order:id,order_number', 'user:id,name']);

            if (! $note->order) {
                return;
            }

            $recipients = $this->recipients((int) $note->user_id);

            if ($recipients->isEmpty()) {
                return;
            }

            Notification::send($recipients, new OrderNoteAddedNotification(
                orderId:     (int) $note->order->id,
                orderNumber: (string) ($note->order->order_number ?? str_pad((string) $note->order->id, 6, '0', STR_PAD_LEFT)),
                noteId:      (int) $note->id,
                authorName:  (string) ($note->user->name ?? 'A team member'),
                excerpt:     Str::limit(trim((string) $note->body), 120, '…'),
            ));
        } catch (\Throwable $e) {
            Log::warning('Order note notification failed', [
                'note'  => $note->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Super-admins (is_admin) + anyone holding orders.notes directly or via a role,
     * excluding the author.
     *
     * @return Collection<int, User>
     */
    private function recipients(int $authorId): Collection
    {
        return User::query()
            ->where('id', '!=', $authorId)
            ->where(function ($query) {
                $query->where('is_admin', true)
                    ->orWhereHas('permissions', fn ($q) => $q->where('name', self::PERMISSION))
                    ->orWhereHas('roles.permissions', fn ($q) => $q->where('name', self::PERMISSION));
            })
            ->get();
    }
}

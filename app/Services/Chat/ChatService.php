<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Models\Chat\ChatParticipant;
use App\Models\Order;
use App\Models\User;
use App\Notifications\ChatMessageNotification;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * All team-chat business rules live here. The Livewire page only authorises
 * and delegates.
 *
 * Mentions are stored inside the message body as tokens:
 *   @[Display Name](user:12)   #[ORDER-NUMBER](order:157)
 * The composer shows plain "@Name" / "#ORDER"; encodeMentions() converts after
 * validating every mention server-side.
 */
class ChatService
{
    public const PERM_VIEW = 'chat.view';

    public const MENTION_REGEX = '/([@#])\[([^\]\r\n]{1,100})\]\((user|order):(\d+)\)/u';

    private const DISK         = 'local';
    private const MAX_BODY     = 4000;
    private const MAX_MENTIONS = 20;

    // ---------------------------------------------------------------
    // Who can chat
    // ---------------------------------------------------------------

    /** Super admins + anyone holding chat.view directly or through a role. */
    public function eligibleUsers(): Builder
    {
        return User::query()->where(function ($query) {
            $query->where('is_admin', true)
                ->orWhereHas('permissions', fn ($q) => $q->where('name', self::PERM_VIEW))
                ->orWhereHas('roles.permissions', fn ($q) => $q->where('name', self::PERM_VIEW));
        });
    }

    // ---------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------

    /** The user's conversations, newest activity first, with unread counts. */
    public function conversationsFor(User $user): Collection
    {
        $unread = DB::table('chat_messages as m')
            ->selectRaw('count(*)')
            ->whereColumn('m.conversation_id', 'chat_conversations.id')
            ->whereNull('m.deleted_at')
            ->whereRaw('m.id > COALESCE(cp.last_read_message_id, 0)')
            ->where(fn ($q) => $q->whereNull('m.user_id')->orWhere('m.user_id', '!=', $user->id));

        return ChatConversation::query()
            ->join('chat_participants as cp', function ($join) use ($user) {
                $join->on('cp.conversation_id', '=', 'chat_conversations.id')
                    ->where('cp.user_id', '=', $user->id);
            })
            ->select('chat_conversations.*', 'cp.last_read_message_id', 'cp.is_muted', 'cp.role as my_role')
            ->selectSub($unread, 'unread_count')
            ->with(['participants.user:id,name', 'latestMessage.user:id,name'])
            ->orderByRaw('COALESCE(chat_conversations.last_message_at, chat_conversations.created_at) DESC')
            ->orderByDesc('chat_conversations.id')
            ->get();
    }

    /** Oldest-to-newest slice of the latest $limit messages (deleted ones included as placeholders). */
    public function recentMessages(ChatConversation $conversation, int $limit = 50): Collection
    {
        return ChatMessage::withTrashed()
            ->where('conversation_id', $conversation->id)
            ->with(['user:id,name', 'attachments'])
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 500)))
            ->get()
            ->reverse()
            ->values();
    }

    public function unreadTotal(User $user): int
    {
        return (int) DB::table('chat_participants as cp')
            ->join('chat_messages as m', 'm.conversation_id', '=', 'cp.conversation_id')
            ->where('cp.user_id', $user->id)
            ->whereNull('m.deleted_at')
            ->whereRaw('m.id > COALESCE(cp.last_read_message_id, 0)')
            ->where(fn ($q) => $q->whereNull('m.user_id')->orWhere('m.user_id', '!=', $user->id))
            ->count();
    }

    public function markRead(ChatConversation $conversation, User $user): void
    {
        $latest = ChatMessage::withTrashed()->where('conversation_id', $conversation->id)->max('id');

        if (! $latest) {
            return;
        }

        ChatParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('last_read_message_id')->orWhere('last_read_message_id', '<', $latest))
            ->update(['last_read_message_id' => $latest]);
    }

    // ---------------------------------------------------------------
    // Conversations
    // ---------------------------------------------------------------

    public function startDirect(User $me, int $otherId): ChatConversation
    {
        if ($me->id === $otherId) {
            throw new DomainException("You can't start a chat with yourself.");
        }

        $other = $this->eligibleUsers()->select('id', 'name')->find($otherId);

        if (! $other) {
            throw new DomainException('That user is not available for chat.');
        }

        $key      = min($me->id, $otherId) . '-' . max($me->id, $otherId);
        $existing = ChatConversation::where('direct_key', $key)->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($me, $other, $key) {
                $conversation = ChatConversation::create([
                    'type'       => 'direct',
                    'direct_key' => $key,
                    'created_by' => $me->id,
                ]);

                $conversation->participants()->create(['user_id' => $me->id, 'role' => 'member']);
                $conversation->participants()->create(['user_id' => $other->id, 'role' => 'member']);

                return $conversation;
            });
        } catch (QueryException $e) {
            // Both people clicked "start chat" at the same moment; the other request won.
            $conversation = ChatConversation::where('direct_key', $key)->first();

            if ($conversation) {
                return $conversation;
            }

            throw $e;
        }
    }

    public function createGroup(User $creator, string $name, array $memberIds): ChatConversation
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Group name must be between 1 and 100 characters.');
        }

        $validIds = $this->eligibleUsers()
            ->whereIn('id', $this->cleanIds($memberIds)->reject(fn ($id) => $id === $creator->id)->all())
            ->pluck('id');

        if ($validIds->isEmpty()) {
            throw new DomainException('Pick at least one other member.');
        }

        return DB::transaction(function () use ($creator, $name, $validIds) {
            $conversation = ChatConversation::create([
                'type'       => 'group',
                'name'       => $name,
                'created_by' => $creator->id,
            ]);

            $conversation->participants()->create(['user_id' => $creator->id, 'role' => 'admin']);

            foreach ($validIds as $id) {
                $conversation->participants()->create(['user_id' => $id, 'role' => 'member']);
            }

            return $conversation;
        });
    }

    public function renameGroup(ChatConversation $conversation, string $name): void
    {
        $this->assertGroup($conversation);

        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Group name must be between 1 and 100 characters.');
        }

        $conversation->update(['name' => $name]);
    }

    public function addMembers(ChatConversation $conversation, array $userIds): int
    {
        $this->assertGroup($conversation);

        $existing = $conversation->participants()->pluck('user_id');

        $validIds = $this->eligibleUsers()
            ->whereIn('id', $this->cleanIds($userIds)->all())
            ->whereNotIn('id', $existing)
            ->pluck('id');

        foreach ($validIds as $id) {
            $conversation->participants()->create(['user_id' => $id, 'role' => 'member']);
        }

        return $validIds->count();
    }

    public function removeMember(ChatConversation $conversation, int $userId): void
    {
        $this->assertGroup($conversation);

        $conversation->participants()->where('user_id', $userId)->delete();

        if (! $conversation->participants()->exists()) {
            $conversation->delete();

            return;
        }

        // Never leave a group without an admin.
        if (! $conversation->participants()->where('role', 'admin')->exists()) {
            $conversation->participants()->orderBy('id')->first()?->update(['role' => 'admin']);
        }
    }

    public function toggleMute(ChatConversation $conversation, User $user): bool
    {
        $participant = ChatParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $participant->update(['is_muted' => ! $participant->is_muted]);

        return (bool) $participant->is_muted;
    }

    // ---------------------------------------------------------------
    // Messages
    // ---------------------------------------------------------------

    /**
     * @param array<int, array{type?: string, id?: int|string, label?: string}> $mentions
     * @param array<int, UploadedFile> $files
     */
    public function sendMessage(
        User $sender,
        ChatConversation $conversation,
        string $body,
        array $mentions = [],
        array $files = []
    ): ChatMessage {
        $this->assertParticipant($conversation, $sender);

        $body = $this->clean($body);

        if ($body === '' && empty($files)) {
            throw new DomainException('Write a message or attach a file.');
        }

        if (mb_strlen($body) > self::MAX_BODY) {
            throw new DomainException('Message is too long (max ' . self::MAX_BODY . ' characters).');
        }

        [$stored, $mentionRows] = $this->encodeMentions($sender, $body, $mentions);

        $savedPaths = [];

        try {
            $message = DB::transaction(function () use ($sender, $conversation, $stored, $mentionRows, $files, &$savedPaths) {
                $message = ChatMessage::create([
                    'conversation_id' => $conversation->id,
                    'user_id'         => $sender->id,
                    'body'            => $stored,
                ]);

                foreach ($mentionRows as $row) {
                    $message->mentions()->create($row);
                }

                foreach ($files as $file) {
                    $path = $file->store('chat/' . $conversation->id, self::DISK);
                    $savedPaths[] = $path;

                    $message->attachments()->create([
                        'path'          => $path,
                        'original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 200, ''),
                        'mime'          => $file->getMimeType(),
                        'size'          => (int) $file->getSize(),
                    ]);
                }

                $conversation->forceFill(['last_message_at' => now()])->save();

                ChatParticipant::where('conversation_id', $conversation->id)
                    ->where('user_id', $sender->id)
                    ->update(['last_read_message_id' => $message->id]);

                return $message;
            });
        } catch (\Throwable $e) {
            foreach ($savedPaths as $path) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }

        $this->notifyRecipients($message, $conversation, $sender, $mentionRows);

        return $message;
    }

    public function editMessage(User $user, int $messageId, string $body, array $mentions = []): ChatMessage
    {
        $message = ChatMessage::with('conversation')->findOrFail($messageId);

        if ($message->user_id !== $user->id) {
            throw new DomainException('You can only edit your own messages.');
        }

        $this->assertParticipant($message->conversation, $user);

        $body = $this->clean($body);

        if ($body === '' && ! $message->attachments()->exists()) {
            throw new DomainException('A message cannot be empty.');
        }

        if (mb_strlen($body) > self::MAX_BODY) {
            throw new DomainException('Message is too long (max ' . self::MAX_BODY . ' characters).');
        }

        [$stored, $mentionRows] = $this->encodeMentions($user, $body, $mentions);

        DB::transaction(function () use ($message, $stored, $mentionRows) {
            $message->update(['body' => $stored, 'edited_at' => now()]);
            $message->mentions()->delete();

            foreach ($mentionRows as $row) {
                $message->mentions()->create($row);
            }
        });

        return $message->refresh();
    }

    public function deleteMessage(User $user, int $messageId): void
    {
        $message = ChatMessage::with(['conversation', 'attachments'])->findOrFail($messageId);

        if ($message->user_id !== $user->id) {
            throw new DomainException('You can only delete your own messages.');
        }

        $this->assertParticipant($message->conversation, $user);

        foreach ($message->attachments as $attachment) {
            Storage::disk(self::DISK)->delete($attachment->path);
        }

        DB::transaction(function () use ($message) {
            $message->attachments()->delete();
            $message->mentions()->delete();
            $message->delete(); // soft delete: shows "This message was deleted"
        });
    }

    // ---------------------------------------------------------------
    // Mention search (used by the composer autocomplete)
    // ---------------------------------------------------------------

    /** @return array<int, array{id: int, label: string, sub: string}> */
    public function searchUsers(User $me, string $q): array
    {
        $q = trim($q);

        return $this->eligibleUsers()
            ->where('id', '!=', $me->id)
            ->when($q !== '', fn ($b) => $b->where('name', 'like', '%' . $this->like($q) . '%'))
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => (int) $u->id, 'label' => (string) $u->name, 'sub' => ''])
            ->all();
    }

    /** @return array<int, array{id: int, label: string, sub: string}> */
    public function searchOrders(User $me, string $q): array
    {
        $q = trim($q);

        if (! $me->can('orders.view')) {
            return [];
        }

        $like = '%' . $this->like($q) . '%';

        return Order::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($b) => $b->where('order_number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $like)))
            ->latest('id')
            ->limit(6)
            ->get(['id', 'order_number', 'customer_name', 'status'])
            ->map(fn ($o) => [
                'id'    => (int) $o->id,
                'label' => (string) ($o->order_number ?: $o->id),
                'sub'   => trim($o->customer_name . ' · ' . ucfirst(str_replace('_', ' ', (string) $o->status)), ' ·'),
            ])
            ->all();
    }

    // ---------------------------------------------------------------
    // Presentation helpers (called from the blade view)
    // ---------------------------------------------------------------

    /** Splits a stored body into text / user / order segments. */
    public function segments(string $body): array
    {
        $segments = [];
        $last     = 0;

        if (preg_match_all(self::MENTION_REGEX, $body, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $m) {
                $start = $m[0][1];

                if ($start > $last) {
                    $segments[] = ['type' => 'text', 'value' => substr($body, $last, $start - $last)];
                }

                $segments[] = ['type' => $m[3][0], 'id' => (int) $m[4][0], 'label' => $m[2][0]];
                $last       = $start + strlen($m[0][0]);
            }
        }

        if ($last < strlen($body)) {
            $segments[] = ['type' => 'text', 'value' => substr($body, $last)];
        }

        return $segments;
    }

    /** Stored body -> composer text + mention list (for editing). */
    public function decodeForEdit(string $body): array
    {
        $mentions = [];

        $text = preg_replace_callback(self::MENTION_REGEX, function ($m) use (&$mentions) {
            $mentions[] = ['type' => $m[3], 'id' => (int) $m[4], 'label' => $m[2]];

            return $m[1] . $m[2];
        }, $body);

        return ['text' => $text ?? $body, 'mentions' => $mentions];
    }

    public function plainText(string $body): string
    {
        return (string) preg_replace_callback(self::MENTION_REGEX, fn ($m) => $m[1] . $m[2], $body);
    }

    public function conversationName(ChatConversation $conversation, int $meId): string
    {
        if ($conversation->isGroup()) {
            return $conversation->name ?: 'Group';
        }

        $other = $conversation->participants->firstWhere(fn ($p) => $p->user_id !== $meId);

        return $other?->user?->name ?? 'Deleted user';
    }

    public function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $out   = '';

        foreach (array_slice(array_filter($words), 0, 2) as $word) {
            $out .= mb_substr($word, 0, 1);
        }

        return Str::upper($out !== '' ? $out : '?');
    }

    public function preview(?ChatMessage $message, ChatConversation $conversation, int $meId): string
    {
        if (! $message) {
            return 'No messages yet';
        }

        $text = trim($this->plainText($message->body));
        $text = $text !== '' ? Str::limit(str_replace("\n", ' ', $text), 60) : 'Attachment';

        if ($message->user_id === $meId) {
            return 'You: ' . $text;
        }

        if ($conversation->isGroup() && $message->user) {
            return Str::before($message->user->name, ' ') . ': ' . $text;
        }

        return $text;
    }

    // ---------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------

    private function assertParticipant(ChatConversation $conversation, User $user): void
    {
        $isMember = ChatParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember) {
            throw new DomainException('You are not a member of this conversation.');
        }
    }

    private function assertGroup(ChatConversation $conversation): void
    {
        if (! $conversation->isGroup()) {
            throw new DomainException('This action only applies to group chats.');
        }
    }

    private function cleanIds(array $ids): Collection
    {
        return collect($ids)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->values();
    }

    private function clean(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $body = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $body);

        return trim($body);
    }

    private function like(string $q): string
    {
        return addcslashes($q, '%_\\');
    }

    /**
     * Validates every client-supplied mention and rewrites "@Name" / "#ORDER"
     * in the body into stored tokens.
     *
     * @return array{0: string, 1: array<int, array{type: string, user_id: ?int, order_id: ?int}>}
     */
    private function encodeMentions(User $sender, string $body, array $mentions): array
    {
        // Neutralise hand-typed token syntax so a client can never forge a mention.
        $body = preg_replace(self::MENTION_REGEX, '$1$2', $body) ?? $body;

        $canMentionOrders = $sender->can('orders.view');
        $accepted         = [];

        foreach (array_slice($mentions, 0, self::MAX_MENTIONS) as $mention) {
            $type = $mention['type'] ?? null;
            $id   = (int) ($mention['id'] ?? 0);

            if (! in_array($type, ['user', 'order'], true) || $id <= 0 || isset($accepted[$type . ':' . $id])) {
                continue;
            }

            if ($type === 'user') {
                $user = $this->eligibleUsers()->select('id', 'name')->find($id);

                if (! $user) {
                    continue;
                }

                $prefix = '@';
                $label  = (string) $user->name;
                $row    = ['type' => 'user', 'user_id' => (int) $user->id, 'order_id' => null];
            } else {
                if (! $canMentionOrders) {
                    continue;
                }

                $order = Order::select('id', 'order_number')->find($id);

                if (! $order) {
                    continue;
                }

                $prefix = '#';
                $label  = (string) ($order->order_number ?: $order->id);
                $row    = ['type' => 'order', 'user_id' => null, 'order_id' => (int) $order->id];
            }

            if ($label === '' || mb_strlen($label) > 100 || preg_match('/[\[\]\r\n]/u', $label)) {
                continue;
            }

            if (! str_contains($body, $prefix . $label)) {
                continue;
            }

            $accepted[$type . ':' . $id] = compact('prefix', 'label', 'type', 'id', 'row');
        }

        // Longest labels first, so "@Alice Smith" is tokenised before "@Alice".
        uasort($accepted, fn ($a, $b) => mb_strlen($b['label']) <=> mb_strlen($a['label']));

        foreach ($accepted as $item) {
            $pattern = '/' . preg_quote($item['prefix'] . $item['label'], '/') . '(?![\p{L}\p{N}_])/u';

            $body = (string) preg_replace_callback(
                $pattern,
                fn () => $item['prefix'] . '[' . $item['label'] . '](' . $item['type'] . ':' . $item['id'] . ')',
                $body
            );
        }

        return [$body, array_values(array_map(fn ($item) => $item['row'], $accepted))];
    }

    /**
     * Push for DMs / mentions / un-muted group messages. Bell entry for mentions
     * only. A notification problem must never fail the send.
     */
    private function notifyRecipients(ChatMessage $message, ChatConversation $conversation, User $sender, array $mentionRows): void
    {
        try {
            $mentionedIds = collect($mentionRows)
                ->where('type', 'user')
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === $sender->id)
                ->unique()
                ->values();

            $excerpt = Str::limit(trim($this->plainText($message->body)), 140, '…');

            if ($excerpt === '') {
                $excerpt = 'Sent an attachment';
            }

            $groupLabel   = $conversation->isGroup() ? (string) $conversation->name : '';
            $participants = $conversation->participants()->with('user')->get()
                ->reject(fn ($p) => $p->user_id === $sender->id);

            foreach ($participants as $participant) {
                $user = $participant->user;

                if (! $user || ! $user->can(self::PERM_VIEW)) {
                    continue;
                }

                $mentioned = $mentionedIds->contains($user->id);

                if (! $mentioned && $participant->is_muted) {
                    continue;
                }

                $kind = $mentioned ? 'mention' : ($conversation->isDirect() ? 'direct' : 'group');

                $user->notify(new ChatMessageNotification(
                    conversationId: (int) $conversation->id,
                    messageId: (int) $message->id,
                    senderName: (string) $sender->name,
                    groupLabel: $groupLabel,
                    excerpt: $excerpt,
                    kind: $kind,
                    canOpen: true,
                ));
            }

            // Mentioned people who are not in this conversation: notify, but they cannot open it.
            foreach ($mentionedIds->diff($participants->pluck('user_id')) as $userId) {
                $user = User::find($userId);

                if (! $user || ! $user->can(self::PERM_VIEW)) {
                    continue;
                }

                $user->notify(new ChatMessageNotification(
                    conversationId: (int) $conversation->id,
                    messageId: (int) $message->id,
                    senderName: (string) $sender->name,
                    groupLabel: $groupLabel,
                    excerpt: $excerpt,
                    kind: 'mention',
                    canOpen: false,
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Chat notification failed', ['message' => $message->id, 'error' => $e->getMessage()]);
        }
    }
}

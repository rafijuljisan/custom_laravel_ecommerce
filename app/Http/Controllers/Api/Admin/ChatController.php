<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chat\ChatAttachment;
use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Models\Chat\ChatParticipant;
use App\Models\User;
use App\Services\Chat\ChatService;
use App\Support\ChatPresenter;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/**
 * Mobile API for team chat. Mirrors App\Livewire\Admin\Chat: every rule lives
 * in ChatService, this controller only authorises, validates and formats.
 */
class ChatController extends Controller
{
    public function __construct(
        private ChatService $chat,
        private ChatPresenter $presenter,
    ) {
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /** Only returns a conversation the signed-in user belongs to. */
    private function findConversation(User $me, int $id): ChatConversation
    {
        $conversation = ChatConversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $me->id))
            ->with('participants.user:id,name')
            ->find($id);

        abort_unless($conversation, 404, 'Conversation not found.');

        return $conversation;
    }

    /** @return array<int, array<string, mixed>> */
    private function parseMentions(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter($raw, 'is_array'));
    }

    private function presentOne(ChatMessage $message, User $me): array
    {
        $message->load(['user:id,name', 'attachments']);

        return $this->presenter->messages(collect([$message]), $me)[0];
    }

    // ---------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unread' => $this->chat->unreadTotal($request->user())]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $me            = $request->user();
        $conversations = $this->chat->conversationsFor($me);

        return response()->json([
            'data' => $conversations
                ->map(fn ($c) => $this->presenter->conversation($c, (int) $me->id))
                ->values(),
            'meta' => [
                'unread_total' => $this->chat->unreadTotal($me),
            ],
        ]);
    }

    public function messages(Request $request, int $conversation): JsonResponse
    {
        $me           = $request->user();
        $conversation = $this->findConversation($me, $conversation);

        $limit    = max(1, min((int) $request->query('limit', 50), 100));
        $beforeId = (int) $request->query('before_id', 0);

        $query = ChatMessage::withTrashed()
            ->where('conversation_id', $conversation->id)
            ->with(['user:id,name', 'attachments'])
            ->orderByDesc('id');

        if ($beforeId > 0) {
            $query->where('id', '<', $beforeId);
        }

        $rows     = $query->limit($limit + 1)->get();
        $hasMore  = $rows->count() > $limit;
        $messages = $rows->take($limit)->reverse()->values();

        // Opening / polling the latest page counts as reading it (same as the web page).
        if ($beforeId === 0) {
            $this->chat->markRead($conversation, $me);
        }

        $lastOwnId  = $messages->where('user_id', $me->id)->whereNull('deleted_at')->last()?->id;
        $others     = $conversation->participants->where('user_id', '!=', $me->id);
        $otherCount = $others->count();
        $seenCount  = $lastOwnId
            ? $others->filter(fn ($p) => (int) $p->last_read_message_id >= $lastOwnId)->count()
            : 0;

        $mine = $conversation->participants->firstWhere('user_id', $me->id);

        return response()->json([
            'data' => $this->presenter->messages($messages, $me),
            'meta' => [
                'has_more'    => $hasMore,
                'last_own_id' => $lastOwnId ? (int) $lastOwnId : null,
                'seen_count'  => $seenCount,
                'other_count' => $otherCount,
                'can_send'    => (bool) $me->can('chat.send'),
                'conversation' => [
                    'id'            => (int) $conversation->id,
                    'type'          => (string) $conversation->type,
                    'is_group'      => $conversation->isGroup(),
                    'name'          => $this->chat->conversationName($conversation, (int) $me->id),
                    'members_count' => $conversation->participants->count(),
                    'is_muted'      => (bool) ($mine?->is_muted ?? false),
                ],
            ],
        ]);
    }

    // ---------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------

    public function send(Request $request, int $conversation): JsonResponse
    {
        $me           = $request->user();
        $conversation = $this->findConversation($me, $conversation);

        $request->validate([
            'body'    => 'nullable|string|max:4000',
            'files'   => 'nullable|array|max:5',
            'files.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip',
        ], [], [
            'files.*' => 'attachment',
        ]);

        // Same limiter key as the web composer, so both clients share one budget.
        $rateKey = 'chat-send:' . $me->id;

        if (RateLimiter::tooManyAttempts($rateKey, 30)) {
            return response()->json(['message' => 'You are sending messages too quickly. Please wait a moment.'], 429);
        }

        RateLimiter::hit($rateKey, 60);

        try {
            $message = $this->chat->sendMessage(
                $me,
                $conversation,
                (string) $request->input('body', ''),
                $this->parseMentions($request->input('mentions')),
                Arr::wrap($request->file('files', []))
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Chat API send failed', ['conversation' => $conversation->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not send the message. Please try again.'], 500);
        }

        return response()->json(['data' => $this->presentOne($message, $me)], 201);
    }

    public function update(Request $request, int $message): JsonResponse
    {
        $me = $request->user();

        $request->validate([
            'body' => 'nullable|string|max:4000',
        ]);

        try {
            $updated = $this->chat->editMessage(
                $me,
                $message,
                (string) $request->input('body', ''),
                $this->parseMentions($request->input('mentions'))
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $this->presentOne($updated, $me)]);
    }

    public function destroy(Request $request, int $message): JsonResponse
    {
        try {
            $this->chat->deleteMessage($request->user(), $message);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Message deleted.']);
    }

    // ---------------------------------------------------------------
    // Mention autocomplete
    // ---------------------------------------------------------------

    public function mentions(Request $request): JsonResponse
    {
        $me   = $request->user();
        $type = $request->query('type') === 'order' ? 'order' : 'user';
        $q    = mb_substr(trim((string) $request->query('q', '')), 0, 30);

        $items = $type === 'order'
            ? $this->chat->searchOrders($me, $q)
            : $this->chat->searchUsers($me, $q);

        return response()->json(['data' => $items]);
    }

    // ---------------------------------------------------------------
    // Attachments (bearer-token version of admin.chat.attachment)
    // ---------------------------------------------------------------

    public function attachment(Request $request, ChatAttachment $attachment)
    {
        $user = $request->user();

        abort_unless($user && $user->can('chat.view'), 403);

        $conversationId = $attachment->message?->conversation_id;

        abort_unless(
            $conversationId && ChatParticipant::where('conversation_id', $conversationId)
                ->where('user_id', $user->id)
                ->exists(),
            403
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response(
            $attachment->path,
            $attachment->original_name,
            [
                'Content-Type'           => $attachment->mime ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control'          => 'private, max-age=3600',
            ],
            $attachment->isImage() ? 'inline' : 'attachment'
        );
    }
}

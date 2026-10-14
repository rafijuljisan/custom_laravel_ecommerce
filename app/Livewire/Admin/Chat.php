<?php

namespace App\Livewire\Admin;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Models\Order;
use App\Services\Chat\ChatService;
use DomainException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Team Chat')]
class Chat extends Component
{
    use WithFileUploads;

    #[Url(as: 'c')]
    public ?int $conversationId = null;

    public int $limit = 50;

    /** direct | group | settings | null */
    public ?string $modal = null;

    public string $userSearch  = '';
    public string $groupName   = '';
    public array  $groupMembers = [];
    public array  $addMembers  = [];
    public string $renameValue = '';

    public ?int    $editingId = null;
    public array   $uploads   = [];
    public ?string $error     = null;

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function service(): ChatService
    {
        return app(ChatService::class);
    }

    private function guard(string $permission = ChatService::PERM_VIEW): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }

    /** Only returns a conversation the signed-in user belongs to. */
    private function findConversation(?int $id): ?ChatConversation
    {
        if (! $id) {
            return null;
        }

        return ChatConversation::whereHas('participants', fn ($q) => $q->where('user_id', auth()->id()))->find($id);
    }

    private function manageableGroup(): ?ChatConversation
    {
        $conversation = $this->findConversation($this->conversationId);

        if (! $conversation || ! $conversation->isGroup()) {
            return null;
        }

        $isGroupAdmin = $conversation->participants()
            ->where('user_id', auth()->id())
            ->where('role', 'admin')
            ->exists();

        return ($isGroupAdmin || auth()->user()->can('chat.manage-groups')) ? $conversation : null;
    }

    // ---------------------------------------------------------------
    // Lifecycle
    // ---------------------------------------------------------------

    public function mount(): void
    {
        $this->guard();

        if ($this->conversationId && ! $this->findConversation($this->conversationId)) {
            $this->conversationId = null;
        }
    }

    // ---------------------------------------------------------------
    // Navigation
    // ---------------------------------------------------------------

    public function selectConversation(int $id): void
    {
        $this->guard();

        $this->error = null;

        if (! $this->findConversation($id)) {
            $this->conversationId = null;

            return;
        }

        $this->conversationId = $id;
        $this->limit          = 50;
        $this->editingId      = null;
        $this->uploads        = [];
        $this->modal          = null;

        $this->dispatch('chat-reset');
    }

    public function closeConversation(): void
    {
        $this->conversationId = null;
        $this->editingId      = null;
        $this->error          = null;

        $this->dispatch('chat-reset');
    }

    public function loadOlder(): void
    {
        $this->guard();

        $this->limit = min($this->limit + 50, 500);
    }

    // ---------------------------------------------------------------
    // Modals
    // ---------------------------------------------------------------

    public function openModal(string $name): void
    {
        $required = match ($name) {
            'direct'   => 'chat.start-direct',
            'group'    => 'chat.create-group',
            'settings' => ChatService::PERM_VIEW,
            default    => null,
        };

        if ($required === null) {
            return;
        }

        $this->guard($required);

        $this->reset(['userSearch', 'groupName', 'groupMembers', 'addMembers', 'renameValue']);
        $this->resetValidation();
        $this->error = null;

        if ($name === 'settings') {
            $conversation = $this->findConversation($this->conversationId);

            if (! $conversation || ! $conversation->isGroup()) {
                return;
            }

            $this->renameValue = (string) $conversation->name;
        }

        $this->modal = $name;
    }

    public function closeModal(): void
    {
        $this->modal = null;
        $this->resetValidation();
    }

    // ---------------------------------------------------------------
    // Start chats
    // ---------------------------------------------------------------

    public function openDirect(int $userId): void
    {
        $this->guard('chat.start-direct');

        try {
            $conversation = $this->service()->startDirect(auth()->user(), $userId);
        } catch (DomainException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $this->conversationId = $conversation->id;
        $this->modal          = null;
        $this->error          = null;
        $this->dispatch('chat-reset');
    }

    public function createGroup(): void
    {
        $this->guard('chat.create-group');

        $this->validate([
            'groupName'      => 'required|string|min:2|max:100',
            'groupMembers'   => 'required|array|min:1',
            'groupMembers.*' => 'integer',
        ], [], [
            'groupName'    => 'group name',
            'groupMembers' => 'members',
        ]);

        try {
            $conversation = $this->service()->createGroup(auth()->user(), $this->groupName, $this->groupMembers);
        } catch (DomainException $e) {
            $this->addError('groupName', $e->getMessage());

            return;
        }

        $this->conversationId = $conversation->id;
        $this->modal          = null;
        $this->error          = null;
        $this->reset(['groupName', 'groupMembers', 'userSearch']);
        $this->dispatch('chat-reset');
    }

    // ---------------------------------------------------------------
    // Messages
    // ---------------------------------------------------------------

    /**
     * @param array<int, array{type?: string, id?: int|string, label?: string}> $mentions
     */
    public function send(string $body = '', array $mentions = []): bool
    {
        $this->guard('chat.send');

        $this->error = null;

        $conversation = $this->findConversation($this->conversationId);

        if (! $conversation) {
            $this->error = 'Select a conversation first.';

            return false;
        }

        $rateKey = 'chat-send:' . auth()->id();

        if (RateLimiter::tooManyAttempts($rateKey, 30)) {
            $this->error = 'You are sending messages too quickly. Please wait a moment.';

            return false;
        }

        if (! $this->editingId) {
            $this->validate([
                'uploads'   => 'array|max:5',
                'uploads.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip',
            ], [], [
                'uploads.*' => 'attachment',
            ]);
        }

        try {
            if ($this->editingId) {
                $this->service()->editMessage(auth()->user(), $this->editingId, $body, $mentions);
                $this->editingId = null;
            } else {
                RateLimiter::hit($rateKey, 60);

                $this->service()->sendMessage(auth()->user(), $conversation, $body, $mentions, $this->uploads);
                $this->uploads = [];
            }
        } catch (DomainException $e) {
            $this->error = $e->getMessage();

            return false;
        } catch (\Throwable $e) {
            Log::error('Chat send failed', ['conversation' => $conversation->id, 'error' => $e->getMessage()]);
            $this->error = 'Could not send the message. Please try again.';

            return false;
        }

        return true;
    }

    public function clearUploads(): void
    {
        $this->uploads = [];
        $this->resetValidation('uploads');
        $this->resetValidation('uploads.*');
    }

    public function startEdit(int $messageId): void
    {
        $this->guard('chat.send');

        if (! $this->findConversation($this->conversationId)) {
            return;
        }

        $message = ChatMessage::where('conversation_id', $this->conversationId)
            ->where('user_id', auth()->id())
            ->find($messageId);

        if (! $message) {
            return;
        }

        $decoded         = $this->service()->decodeForEdit($message->body);
        $this->editingId = $message->id;
        $this->error     = null;

        $this->dispatch('chat-edit', text: $decoded['text'], mentions: $decoded['mentions']);
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
    }

    public function deleteMessage(int $messageId): void
    {
        $this->guard('chat.send');

        if (! $this->findConversation($this->conversationId)) {
            return;
        }

        try {
            $message = ChatMessage::where('conversation_id', $this->conversationId)->findOrFail($messageId);
            $this->service()->deleteMessage(auth()->user(), $message->id);
        } catch (DomainException $e) {
            $this->error = $e->getMessage();

            return;
        }

        if ($this->editingId === $messageId) {
            $this->editingId = null;
            $this->dispatch('chat-reset');
        }
    }

    /**
     * Composer autocomplete. Returns [] for anything the user may not mention.
     *
     * @return array<int, array{id: int, label: string, sub: string}>
     */
    public function searchMentions(string $type, string $q): array
    {
        $this->guard('chat.send');

        $q = mb_substr(trim($q), 0, 30);

        return $type === 'order'
            ? $this->service()->searchOrders(auth()->user(), $q)
            : $this->service()->searchUsers(auth()->user(), $q);
    }

    // ---------------------------------------------------------------
    // Conversation settings
    // ---------------------------------------------------------------

    public function toggleMute(): void
    {
        $this->guard();

        $conversation = $this->findConversation($this->conversationId);

        if ($conversation) {
            $this->service()->toggleMute($conversation, auth()->user());
        }
    }

    public function renameGroup(): void
    {
        $this->guard();

        $conversation = $this->manageableGroup();

        abort_unless($conversation, 403);

        $this->validate(['renameValue' => 'required|string|min:2|max:100'], [], ['renameValue' => 'group name']);

        try {
            $this->service()->renameGroup($conversation, $this->renameValue);
        } catch (DomainException $e) {
            $this->addError('renameValue', $e->getMessage());
        }
    }

    public function addGroupMembers(): void
    {
        $this->guard();

        $conversation = $this->manageableGroup();

        abort_unless($conversation, 403);

        try {
            $this->service()->addMembers($conversation, $this->addMembers);
        } catch (DomainException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $this->reset(['addMembers', 'userSearch']);
    }

    public function removeMember(int $userId): void
    {
        $this->guard();

        if ($userId === auth()->id()) {
            $this->leaveGroup();

            return;
        }

        $conversation = $this->manageableGroup();

        abort_unless($conversation, 403);

        try {
            $this->service()->removeMember($conversation, $userId);
        } catch (DomainException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function leaveGroup(): void
    {
        $this->guard();

        $conversation = $this->findConversation($this->conversationId);

        if (! $conversation || ! $conversation->isGroup()) {
            return;
        }

        $this->service()->removeMember($conversation, auth()->id());

        $this->conversationId = null;
        $this->modal          = null;
        $this->editingId      = null;
        $this->dispatch('chat-reset');
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $me      = auth()->user();
        $service = $this->service();

        $conversations = $service->conversationsFor($me);
        $active        = $this->conversationId ? $conversations->firstWhere('id', $this->conversationId) : null;

        if ($this->conversationId && ! $active) {
            $this->conversationId = null;
        }

        $messages       = collect();
        $orders         = collect();
        $lastOwnId      = null;
        $seenCount      = 0;
        $otherCount     = 0;
        $canViewOrders  = $me->can('orders.view');

        if ($active) {
            $messages = $service->recentMessages($active, $this->limit);

            if ((int) $active->unread_count > 0) {
                $service->markRead($active, $me);
                $active->unread_count = 0;
            }

            if ($canViewOrders) {
                $orderIds = $messages
                    ->reject(fn ($m) => $m->trashed())
                    ->flatMap(fn ($m) => $service->segments($m->body))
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

            $lastOwnId   = $messages->where('user_id', $me->id)->whereNull('deleted_at')->last()?->id;
            $others      = $active->participants->where('user_id', '!=', $me->id);
            $otherCount  = $others->count();
            $seenCount   = $lastOwnId
                ? $others->filter(fn ($p) => (int) $p->last_read_message_id >= $lastOwnId)->count()
                : 0;
        }

        $people = collect();

        if (in_array($this->modal, ['direct', 'group', 'settings'], true)) {
            $exclude = [$me->id];

            if ($this->modal === 'settings' && $active) {
                $exclude = array_merge($exclude, $active->participants->pluck('user_id')->all());
            }

            $search = trim($this->userSearch);

            $people = $service->eligibleUsers()
                ->whereNotIn('id', $exclude)
                ->when($search !== '', fn ($q) => $q->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%'))
                ->orderBy('name')
                ->limit(30)
                ->get(['id', 'name', 'email']);
        }

        return view('livewire.admin.chat', [
            'chat'            => $service,
            'me'              => $me,
            'conversations'   => $conversations,
            'active'          => $active,
            'messages'        => $messages,
            'orders'          => $orders,
            'canViewOrders'   => $canViewOrders,
            'lastOwnId'       => $lastOwnId,
            'seenCount'       => $seenCount,
            'otherCount'      => $otherCount,
            'people'          => $people,
            'hasMore'         => $messages->count() >= $this->limit,
            'canSend'         => $me->can('chat.send'),
            'canStartDirect'  => $me->can('chat.start-direct'),
            'canCreateGroup'  => $me->can('chat.create-group'),
            'canManage'       => $active && $active->isGroup()
                && ($active->my_role === 'admin' || $me->can('chat.manage-groups')),
        ]);
    }
}

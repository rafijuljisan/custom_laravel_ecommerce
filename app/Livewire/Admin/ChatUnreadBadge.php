<?php

namespace App\Livewire\Admin;

use App\Services\Chat\ChatService;
use Livewire\Component;

/**
 * Small unread-messages pill for the sidebar "Team Chat" link.
 */
class ChatUnreadBadge extends Component
{
    public function render()
    {
        $user  = auth()->user();
        $count = ($user && $user->can(ChatService::PERM_VIEW))
            ? app(ChatService::class)->unreadTotal($user)
            : 0;

        return view('livewire.admin.chat-unread-badge', ['count' => $count]);
    }
}

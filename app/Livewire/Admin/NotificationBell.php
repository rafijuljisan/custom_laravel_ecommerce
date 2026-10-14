<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class NotificationBell extends Component
{
    public function markRead($id)
    {
        $notification = Auth::user()->notifications()->find($id);
        if (!$notification) {
            return;
        }

        $notification->markAsRead();

        return $this->redirectForType($notification->data['type'] ?? null, $notification->data);
    }

    /** Map a notification's type to its dedicated admin page. */
    private function redirectForType(?string $type, array $data)
    {
        return match ($type) {
            'new_order'  => redirect()->route('admin.orders.show', $data['order_id']),
            'order_note' => redirect()->route('admin.orders.show', $data['order_id']),
            'return_request',
            'courier_note' => redirect()->route('admin.orders.show', $data['order_id']),
            'chat_mention' => ! empty($data['conversation_id'])
                ? redirect()->route('admin.chat', ['c' => $data['conversation_id']])
                : null,
            default     => null, // stay on current page for unknown/unhandled types
        };
    }

    public function markAllRead()
    {
        // Using () targets the database query directly, making it much faster
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function deleteAll()
    {
        // Delete all directly from the database
        Auth::user()->notifications()->delete();
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.admin.notification-bell', [
            'notifications' => $user->notifications()->latest()->take(10)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}

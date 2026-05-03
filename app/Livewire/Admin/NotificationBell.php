<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class NotificationBell extends Component
{
    public function markRead($id)
    {
        $notification = Auth::user()->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
        }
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

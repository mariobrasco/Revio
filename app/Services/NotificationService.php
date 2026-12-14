<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

/**
 * Component: Notification Service (INotification)
 */
class NotificationService
{
    public function notify(int $userId, string $message, ?string $link = null): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'message' => $message,
            'link' => $link,
            'is_read' => false,
        ]);
    }

    public function notifyAdmins(string $message, ?string $link = null): void
    {
        $admins = User::where('role', 'Admin')
            ->where('account_status', 'Active')
            ->get();

        foreach ($admins as $admin) {
            $this->notify($admin->id, $message, $link);
        }
    }

    public function markAllRead(User $user): void
    {
        Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}

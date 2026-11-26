<?php

namespace App\Services\Notifications;

use App\Models\MemberInAppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MemberInAppNotificationService
{
    public function list(User $user, int $limit = 30)
    {
        $limit = max(1, min($limit, 100));

        return MemberInAppNotification::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function unreadCount(User $user): int
    {
        return MemberInAppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(User $user, int $notificationId): bool
    {
        $notification = MemberInAppNotification::query()
            ->where('user_id', $user->id)
            ->whereKey($notificationId)
            ->first();

        if (!$notification) {
            return false;
        }

        if (!$notification->read_at) {
            $notification->read_at = now();
            $notification->save();
        }

        return true;
    }

    public function markAllRead(User $user): int
    {
        return MemberInAppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}

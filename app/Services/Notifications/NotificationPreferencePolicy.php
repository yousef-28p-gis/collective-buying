<?php

namespace App\Services\Notifications;

use App\Models\User;

class NotificationPreferencePolicy
{
    public function update(User $actor, User $target): bool
    {
        return (int) $actor->id === (int) $target->id
            && $actor->account_status === 'active';
    }
}

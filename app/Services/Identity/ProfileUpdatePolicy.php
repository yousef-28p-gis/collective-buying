<?php

namespace App\Services\Identity;

use App\Models\User;

class ProfileUpdatePolicy
{
    public function allows(User $actor, User $target): bool
    {
        return (int) $actor->id === (int) $target->id
            && $actor->account_status === 'active';
    }
}

<?php

namespace App\Services\Identity;

use App\Models\User;

class PasswordRecoveryPolicy
{
    public function canRecover(User $user): bool
    {
        return in_array(
            $user->account_status,
            ['active', 'pending'],
            true
        );
    }
}

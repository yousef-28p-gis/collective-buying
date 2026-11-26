<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserSessionRevoker
{
    public function revokeFor(User $user): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->delete();
    }
}

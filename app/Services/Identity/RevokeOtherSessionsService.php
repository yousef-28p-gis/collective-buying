<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RevokeOtherSessionsService
{
    public function list(User $user, ?string $currentSessionId): array
    {
        if (DB::getDriverName() !== 'pgsql'
            && DB::getDriverName() !== 'mysql'
            && DB::getDriverName() !== 'sqlite') {
            return [];
        }

        if (!DB::getSchemaBuilder()->hasTable('sessions')) {
            return [];
        }

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();

        return $sessions->map(function ($session) use ($currentSessionId) {
            return [
                'session_reference' => substr(
                    hash('sha256', $session->id),
                    0,
                    12
                ),
                'is_current' => $currentSessionId !== null
                    && hash_equals($currentSessionId, $session->id),
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_activity' => $session->last_activity,
            ];
        })->all();
    }

    public function revokeOthers(User $user, ?string $currentSessionId): int
    {
        if (!DB::getSchemaBuilder()->hasTable('sessions')) {
            return 0;
        }

        $query = DB::table('sessions')
            ->where('user_id', $user->id);

        if ($currentSessionId !== null) {
            $query->where('id', '<>', $currentSessionId);
        }

        return $query->delete();
    }
}

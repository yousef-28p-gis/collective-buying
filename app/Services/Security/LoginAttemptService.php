<?php

namespace App\Services\Security;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginAttemptService
{
    public function record(
        Request $request,
        string $email,
        bool $successful,
        ?User $user = null
    ): void {
        LoginAttempt::create([
            'user_id' => $user?->id,
            'email_hash' => hash(
                'sha256',
                mb_strtolower(trim($email))
            ),
            'ip_hash' => hash(
                'sha256',
                (string) $request->ip()
            ),
            'successful' => $successful,
            'occurred_at' => now(),
            'metadata' => [
                'user_agent_hash' => hash(
                    'sha256',
                    (string) $request->userAgent()
                ),
            ],
        ]);
    }

    public function failedCountForEmail(string $email, int $minutes = 15): int
    {
        return LoginAttempt::query()
            ->where('email_hash', hash(
                'sha256',
                mb_strtolower(trim($email))
            ))
            ->where('successful', false)
            ->where('occurred_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    public function failedCountForIp(string $ip, int $minutes = 15): int
    {
        return LoginAttempt::query()
            ->where('ip_hash', hash('sha256', $ip))
            ->where('successful', false)
            ->where('occurred_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    public function cleanup(int $days = 90): int
    {
        return DB::table('login_attempts')
            ->where('occurred_at', '<', now()->subDays($days))
            ->delete();
    }
}

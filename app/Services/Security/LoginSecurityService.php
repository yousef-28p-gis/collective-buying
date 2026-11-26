<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\RateLimiter;

class LoginSecurityService
{
    public function tooManyAttempts(string $key): bool
    {
        return RateLimiter::tooManyAttempts(
            $key,
            (int) config('security.login.max_attempts', 5)
        );
    }

    public function hit(string $key): void
    {
        RateLimiter::hit(
            $key,
            (int) config('security.login.decay_seconds', 900)
        );
    }

    public function clear(string $key): void
    {
        RateLimiter::clear($key);
    }

    public function availableIn(string $key): int
    {
        return RateLimiter::availableIn($key);
    }

    public function key(string $email, string $ip): string
    {
        return 'login:' . hash(
            'sha256',
            mb_strtolower(trim($email)) . '|' . $ip
        );
    }
}

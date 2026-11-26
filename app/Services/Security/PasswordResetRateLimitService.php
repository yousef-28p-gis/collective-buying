<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\RateLimiter;

class PasswordResetRateLimitService
{
    public function key(string $email): string
    {
        return 'password-reset:' . hash(
            'sha256',
            mb_strtolower(trim($email))
        );
    }

    public function tooManyAttempts(string $email): bool
    {
        return RateLimiter::tooManyAttempts(
            $this->key($email),
            (int) config('security.password_reset.max_attempts', 3)
        );
    }

    public function hit(string $email): void
    {
        RateLimiter::hit(
            $this->key($email),
            (int) config('security.password_reset.decay_seconds', 900)
        );
    }

    public function clear(string $email): void
    {
        RateLimiter::clear($this->key($email));
    }

    public function availableIn(string $email): int
    {
        return RateLimiter::availableIn($this->key($email));
    }
}

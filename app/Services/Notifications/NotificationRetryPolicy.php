<?php

namespace App\Services\Notifications;

class NotificationRetryPolicy
{
    public function delaySeconds(int $attempt): int
    {
        $attempt = max(1, min($attempt, 20));

        return min(
            3600,
            30 * (2 ** ($attempt - 1))
        );
    }

    public function maxAttempts(): int
    {
        return max(
            1,
            min((int) config('member_notifications.max_attempts', 5), 10)
        );
    }

    public function exhausted(int $attempt): bool
    {
        return $attempt >= $this->maxAttempts();
    }
}

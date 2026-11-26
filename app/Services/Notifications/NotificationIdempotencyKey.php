<?php

namespace App\Services\Notifications;

class NotificationIdempotencyKey
{
    public function make(
        int $userId,
        string $category,
        string $channel,
        string $eventKey
    ): string {
        return hash('sha256', implode('|', [
            $userId,
            $category,
            $channel,
            $eventKey,
        ]));
    }
}

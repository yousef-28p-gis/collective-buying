<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;

class NotificationRecoveryPolicy
{
    public function isStale(
        MemberNotificationDelivery $delivery,
        int $timeoutMinutes
    ): bool {
        if ($delivery->status !== 'processing') {
            return false;
        }

        $startedAt = $delivery->processing_started_at;

        if (!$startedAt) {
            return true;
        }

        return $startedAt->lte(now()->subMinutes($timeoutMinutes));
    }

    public function nextStatus(
        MemberNotificationDelivery $delivery
    ): string {
        if ($delivery->channel === 'in_app') {
            return 'pending';
        }

        if ($delivery->channel === 'email') {
            return 'unknown';
        }

        return 'failed';
    }
}

<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Models\MemberInAppNotification;
use Illuminate\Support\Facades\DB;

class NotificationCleanupService
{
    public function cleanup(int $retentionDays = 180): array
    {
        $retentionDays = max(30, min($retentionDays, 3650));
        $cutoff = now()->subDays($retentionDays);

        return DB::transaction(function () use ($cutoff) {
            $deliveries = MemberNotificationDelivery::query()
                ->whereIn('status', ['sent', 'failed'])
                ->whereNotNull('updated_at')
                ->where('updated_at', '<', $cutoff)
                ->limit(5000)
                ->delete();

            $notifications = MemberInAppNotification::query()
                ->whereNotNull('read_at')
                ->where('read_at', '<', $cutoff)
                ->limit(5000)
                ->delete();

            return [
                'deliveries_deleted' => $deliveries,
                'notifications_deleted' => $notifications,
            ];
        }, 3);
    }
}

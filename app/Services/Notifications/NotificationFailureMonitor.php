<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NotificationFailureMonitor
{
    public function report(): array
    {
        $summary = [
            'failed'  => 0,
            'unknown' => 0,
            'pending' => 0,
            'skipped' => true,
        ];

        try {
            if (!Schema::hasTable('member_notification_deliveries')) {
                return $summary;
            }

            $summary['failed'] = MemberNotificationDelivery::query()
                ->where('status', 'failed')
                ->count();

            $summary['unknown'] = MemberNotificationDelivery::query()
                ->where('status', 'unknown')
                ->count();

            $summary['pending'] = MemberNotificationDelivery::query()
                ->where('status', 'pending')
                ->count();

            $summary['skipped'] = false;
        } catch (Throwable $exception) {
            Log::warning('notification.failure_monitor.unavailable', [
                'exception' => class_basename($exception),
            ]);

            return $summary;
        }

        if ($summary['failed'] > 0 || $summary['unknown'] > 0) {
            Log::warning('notification.failure.summary', [
                'failed'  => $summary['failed'],
                'unknown' => $summary['unknown'],
                'pending' => $summary['pending'],
            ]);
        }

        return $summary;
    }
}

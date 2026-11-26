<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NotificationHealthService
{
    public function inspect(): array
    {
        $database = false;
        $databaseError = null;
        $tablesReady = false;

        try {
            DB::select('SELECT 1');
            $database = true;

            $tablesReady =
                Schema::hasTable('member_notification_deliveries')
                && Schema::hasTable('member_in_app_notifications');
        } catch (Throwable $exception) {
            $databaseError = class_basename($exception);
        }

        $counts = [
            'pending'    => 0,
            'processing' => 0,
            'sent'       => 0,
            'failed'     => 0,
            'unknown'    => 0,
        ];

        if ($database && $tablesReady) {
            foreach (array_keys($counts) as $status) {
                $counts[$status] = MemberNotificationDelivery::query()
                    ->where('status', $status)
                    ->count();
            }
        }

        $healthy = $database && $tablesReady;

        return [
            'status'         => $healthy ? 'ok' : 'degraded',
            'database'       => $database ? 'connected' : 'unavailable',
            'tables'         => $tablesReady ? 'ready' : 'missing',
            'database_error' => $databaseError,
            'deliveries'     => $counts,
            'checked_at'     => now()->toIso8601String(),
        ];
    }
}

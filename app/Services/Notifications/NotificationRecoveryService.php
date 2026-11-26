<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationRecoveryService
{
    public function __construct(
        private readonly NotificationRecoveryPolicy $policy
    ) {}

    public function recover(
        int $timeoutMinutes = 15,
        int $limit = 200
    ): array {
        $timeoutMinutes = max(1, min($timeoutMinutes, 1440));
        $limit = max(1, min($limit, 1000));

        $result = [
            'scanned' => 0,
            'in_app_requeued' => 0,
            'email_marked_unknown' => 0,
            'failed' => 0,
        ];

        $cutoff = now()->subMinutes($timeoutMinutes);

        $ids = MemberNotificationDelivery::query()
            ->where('status', 'processing')
            ->where(function ($query) use ($cutoff) {
                $query->whereNull('processing_started_at')
                    ->orWhere('processing_started_at', '<=', $cutoff);
            })
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            $outcome = DB::transaction(function () use ($id, $timeoutMinutes) {
                $delivery = MemberNotificationDelivery::query()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (!$delivery || !$this->policy->isStale(
                    $delivery,
                    $timeoutMinutes
                )) {
                    return 'skipped';
                }

                $next = $this->policy->nextStatus($delivery);

                $delivery->processing_started_at = null;
                $delivery->last_error = 'Recovered after processing timeout.';

                if ($next === 'pending') {
                    $delivery->status = 'pending';
                    $delivery->available_at = now();

                    $delivery->save();

                    return 'in_app_requeued';
                }

                if ($next === 'unknown') {
                    $delivery->status = 'unknown';
                    $delivery->failed_at = null;
                    $delivery->save();

                    return 'email_marked_unknown';
                }

                $delivery->status = 'failed';
                $delivery->failed_at = now();
                $delivery->save();

                return 'failed';
            }, 3);

            if (array_key_exists($outcome, $result)) {
                $result[$outcome]++;
                $result['scanned']++;
            }
        }

        if ($result['scanned'] > 0) {
            Log::warning('notification.recovery.completed', $result);
        }

        return $result;
    }
}

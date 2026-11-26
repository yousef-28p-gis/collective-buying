<?php

namespace App\Services\Notifications;

use App\Models\MemberInAppNotification;
use App\Models\MemberNotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDeliveryProcessor
{
    public function processBatch(int $limit = 50): array
    {
        $limit = max(1, min($limit, 200));

        $ids = DB::transaction(function () use ($limit) {
            return MemberNotificationDelivery::query()
                ->where('status', 'pending')
                ->where(function ($query) {
                    $query->whereNull('available_at')
                        ->orWhere('available_at', '<=', now());
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->skipLocked()
                ->limit($limit)
                ->pluck('id')
                ->all();
        });

        $result = [
            'selected' => count($ids),
            'sent' => 0,
            'failed' => 0,
            'retrying' => 0,
        ];

        foreach ($ids as $id) {
            $outcome = $this->processOne((int) $id);

            if ($outcome === 'sent') {
                $result['sent']++;
            } elseif ($outcome === 'failed') {
                $result['failed']++;
            } elseif ($outcome === 'retrying') {
                $result['retrying']++;
            }
        }

        return $result;
    }

    public function processOne(int $id): string
    {
        $delivery = DB::transaction(function () use ($id) {
            $item = MemberNotificationDelivery::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (!$item || $item->status !== 'pending') {
                return null;
            }

            if ($item->available_at && $item->available_at->isFuture()) {
                return null;
            }

            $item->status = 'processing';
            $item->processing_started_at = now();
            $item->attempts++;
            $item->save();

            return $item;
        });

        if (!$delivery) {
            return 'skipped';
        }

        try {
            $user = User::query()->find($delivery->user_id);

            if (!$user || $user->account_status !== 'active') {
                throw new \RuntimeException('Recipient unavailable.');
            }

            $payload = $delivery->payload ?? [];

            if ($delivery->channel === 'in_app') {
                MemberInAppNotification::query()->firstOrCreate(
                    ['delivery_id' => $delivery->id],
                    [
                        'user_id' => $user->id,
                        'category' => $delivery->category,
                        'title' => $payload['title'],
                        'body' => $payload['body'],
                        'data' => $payload['data'] ?? [],
                    ]
                );
            } elseif ($delivery->channel === 'email') {
                Mail::raw(
                    $payload['body'],
                    function ($message) use ($user, $payload) {
                        $message->to($user->email)
                            ->subject($payload['title']);
                    }
                );
            } else {
                throw new \RuntimeException('Unsupported delivery channel.');
            }

            $delivery->status = 'sent';
            $delivery->sent_at = now();
            $delivery->processing_started_at = null;
            $delivery->last_error = null;
            $delivery->save();

            return 'sent';
        } catch (Throwable $exception) {
            $maxAttempts = (int) config(
                'member_notifications.max_attempts',
                5
            );

            $maxAttempts = max(1, min($maxAttempts, 10));

            $delivery->last_error = mb_substr(
                class_basename($exception) . ': delivery failed',
                0,
                500
            );

            if ($delivery->attempts >= $maxAttempts) {
                $delivery->status = 'failed';
                $delivery->processing_started_at = null;
                $delivery->failed_at = now();
                $delivery->save();

                Log::error('notification.delivery.failed', [
                    'delivery_id' => $delivery->id,
                    'attempts' => $delivery->attempts,
                    'exception' => class_basename($exception),
                ]);

                return 'failed';
            }

            $delay = min(3600, 30 * (2 ** ($delivery->attempts - 1)));

            $delivery->status = 'pending';
            $delivery->processing_started_at = null;
            $delivery->available_at = now()->addSeconds($delay);
            $delivery->save();

            Log::warning('notification.delivery.retry_scheduled', [
                'delivery_id' => $delivery->id,
                'attempts' => $delivery->attempts,
            ]);

            return 'retrying';
        }
    }
}

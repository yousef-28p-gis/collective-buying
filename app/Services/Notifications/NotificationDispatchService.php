<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class NotificationDispatchService
{
    public function __construct(
        private readonly NotificationPayloadValidator $validator,
        private readonly NotificationIdempotencyKey $keys,
        private readonly MemberNotificationPreferences $preferences,
    ) {}

    public function dispatch(
        User $user,
        string $category,
        string $eventKey,
        array $payload
    ): array {
        $categories = config('member_notifications.categories', []);

        if (!in_array($category, $categories, true)) {
            throw ValidationException::withMessages([
                'category' => 'نوع الإشعار غير معتمد.',
            ]);
        }

        if ($user->account_status !== 'active') {
            throw ValidationException::withMessages([
                'account' => 'لا يمكن إرسال إشعار إلى حساب غير نشط.',
            ]);
        }

        if ($eventKey === '' || strlen($eventKey) > 200) {
            throw ValidationException::withMessages([
                'event_key' => 'معرّف الحدث غير صالح.',
            ]);
        }

        $payload = $this->validator->validate($payload);
        $prefs = $this->preferences->get($user);
        $created = [];

        foreach (['email', 'in_app'] as $channel) {
            if (!($prefs[$category][$channel] ?? false)) {
                continue;
            }

            if ($channel === 'email' && empty($user->email)) {
                continue;
            }

            $key = $this->keys->make(
                (int) $user->id,
                $category,
                $channel,
                $eventKey
            );

            $delivery = MemberNotificationDelivery::query()
                ->firstOrCreate(
                    ['idempotency_key' => $key],
                    [
                        'user_id' => $user->id,
                        'category' => $category,
                        'channel' => $channel,
                        'status' => 'pending',
                        'payload' => $payload,
                        'attempts' => 0,
                        'available_at' => now(),
                    ]
                );

            $created[] = [
                'id' => $delivery->id,
                'channel' => $channel,
                'status' => $delivery->status,
                'created' => $delivery->wasRecentlyCreated,
            ];
        }

        Log::info('notification.dispatch.requested', [
            'user_id' => $user->id,
            'category' => $category,
            'delivery_count' => count($created),
        ]);

        return $created;
    }
}

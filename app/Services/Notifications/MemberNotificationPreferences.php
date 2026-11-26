<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberNotificationPreferences
{
    public function defaults(): array
    {
        return config('member_notifications.defaults', []);
    }

    public function get(User $user): array
    {
        $stored = $user->notification_preferences;

        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        if (!is_array($stored)) {
            $stored = [];
        }

        return array_replace_recursive($this->defaults(), $stored);
    }

    public function update(User $actor, array $preferences): array
    {
        $allowedCategories = config('member_notifications.categories', []);
        $allowedChannels = config('member_notifications.channels', []);

        foreach ($preferences as $category => $channels) {
            if (!in_array($category, $allowedCategories, true)) {
                throw ValidationException::withMessages([
                    'preferences' => 'يوجد نوع إشعار غير معتمد.',
                ]);
            }

            if (!is_array($channels)) {
                throw ValidationException::withMessages([
                    'preferences' => 'صيغة تفضيلات الإشعار غير صحيحة.',
                ]);
            }

            foreach ($channels as $channel => $enabled) {
                if (!in_array($channel, $allowedChannels, true)
                    || !is_bool($enabled)) {
                    throw ValidationException::withMessages([
                        'preferences' => 'قناة الإشعار أو قيمتها غير صحيحة.',
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($actor, $preferences) {
            $user = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->account_status !== 'active') {
                throw ValidationException::withMessages([
                    'account' => 'لا يمكن تعديل تفضيلات الحساب حالياً.',
                ]);
            }

            $current = $this->get($user);
            $updated = array_replace_recursive($current, $preferences);

            $user->notification_preferences = $updated;
            $user->save();

            return $updated;
        }, 3);
    }
}

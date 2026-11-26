<?php

namespace App\Services\Notifications;

class NotificationPreferenceSanitizer
{
    public function sanitize(array $preferences): array
    {
        $categories = config('member_notifications.categories', []);
        $channels = config('member_notifications.channels', []);

        $result = [];

        foreach ($categories as $category) {
            if (!isset($preferences[$category])
                || !is_array($preferences[$category])) {
                continue;
            }

            foreach ($channels as $channel) {
                if (isset($preferences[$category][$channel])
                    && is_bool($preferences[$category][$channel])) {
                    $result[$category][$channel] =
                        $preferences[$category][$channel];
                }
            }
        }

        return $result;
    }
}

<?php

namespace App\Services\Notifications;

use App\Models\MemberNotificationDelivery;

class NotificationDeliveryHealth
{
    public function summary(): array
    {
        return [
            'pending' => MemberNotificationDelivery::where('status', 'pending')->count(),
            'processing' => MemberNotificationDelivery::where('status', 'processing')->count(),
            'sent' => MemberNotificationDelivery::where('status', 'sent')->count(),
            'failed' => MemberNotificationDelivery::where('status', 'failed')->count(),
        ];
    }
}

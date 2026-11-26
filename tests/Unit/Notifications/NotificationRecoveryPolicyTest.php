<?php

namespace Tests\Unit\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Services\Notifications\NotificationRecoveryPolicy;
use PHPUnit\Framework\TestCase;

class NotificationRecoveryPolicyTest extends TestCase
{
    public function test_stale_email_becomes_unknown(): void
    {
        $delivery = new MemberNotificationDelivery([
            'status' => 'processing',
            'channel' => 'email',
        ]);

        $this->assertSame(
            'unknown',
            (new NotificationRecoveryPolicy())->nextStatus($delivery)
        );
    }

    public function test_stale_in_app_becomes_pending(): void
    {
        $delivery = new MemberNotificationDelivery([
            'status' => 'processing',
            'channel' => 'in_app',
        ]);

        $this->assertSame(
            'pending',
            (new NotificationRecoveryPolicy())->nextStatus($delivery)
        );
    }
}

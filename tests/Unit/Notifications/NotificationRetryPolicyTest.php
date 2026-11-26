<?php

namespace Tests\Unit\Notifications;

use App\Services\Notifications\NotificationRetryPolicy;
use Tests\TestCase;

class NotificationRetryPolicyTest extends TestCase
{
    public function test_retry_delay_increases_and_is_bounded(): void
    {
        $policy = new NotificationRetryPolicy();

        $this->assertSame(30, $policy->delaySeconds(1));
        $this->assertSame(60, $policy->delaySeconds(2));
        $this->assertSame(120, $policy->delaySeconds(3));
        $this->assertSame(3600, $policy->delaySeconds(20));
    }

    public function test_max_attempts_is_configurable(): void
    {
        config(['member_notifications.max_attempts' => 3]);

        $policy = new NotificationRetryPolicy();

        $this->assertFalse($policy->exhausted(2));
        $this->assertTrue($policy->exhausted(3));
    }
}

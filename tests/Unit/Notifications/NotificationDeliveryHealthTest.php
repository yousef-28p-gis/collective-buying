<?php

namespace Tests\Unit\Notifications;

use App\Services\Notifications\NotificationDeliveryHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDeliveryHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_has_expected_counters(): void
    {
        $result = app(NotificationDeliveryHealth::class)->summary();

        $this->assertArrayHasKey('pending', $result);
        $this->assertArrayHasKey('processing', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
    }
}

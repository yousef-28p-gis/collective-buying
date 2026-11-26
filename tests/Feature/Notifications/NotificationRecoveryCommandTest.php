<?php

namespace Tests\Feature\Notifications;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecoveryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_command_runs(): void
    {
        $this->artisan('notifications:recover')
            ->assertSuccessful();
    }

    public function test_health_command_runs(): void
    {
        $this->artisan('notifications:health')
            ->assertSuccessful();
    }
}

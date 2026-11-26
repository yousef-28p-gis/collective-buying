<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_member_can_check_engine_health(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->getJson('/account/notification-health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_guest_cannot_check_notification_health(): void
    {
        $this->getJson('/account/notification-health')
            ->assertUnauthorized();
    }
}

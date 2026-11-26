<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberNotificationPreferencesReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_can_read_preferences(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->getJson('/account/notification-preferences')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'order_updates',
                'payment_updates',
                'security_alerts',
                'marketing',
            ]]);
    }

    public function test_guest_cannot_read_preferences(): void
    {
        $this->getJson('/account/notification-preferences')
            ->assertUnauthorized();
    }
}

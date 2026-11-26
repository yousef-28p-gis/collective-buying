<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberNotificationPreferencesUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_disable_marketing_email(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'marketing' => ['email' => false],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);

        $user->refresh();

        $this->assertFalse(
            $user->notification_preferences['marketing']['email']
        );
    }

    public function test_member_can_enable_order_email(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'order_updates' => ['email' => true],
                ],
            ])
            ->assertOk();

        $user->refresh();

        $this->assertTrue(
            $user->notification_preferences['order_updates']['email']
        );
    }

    public function test_inactive_member_cannot_update_preferences(): void
    {
        $user = User::factory()->create(['account_status' => 'suspended']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'marketing' => ['email' => true],
                ],
            ])
            ->assertUnprocessable();
    }
}

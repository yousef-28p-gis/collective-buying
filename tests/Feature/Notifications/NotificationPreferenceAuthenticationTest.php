<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferenceAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_preferences(): void
    {
        $this->patchJson('/account/notification-preferences', [
            'preferences' => [
                'marketing' => ['email' => false],
            ],
        ])->assertUnauthorized();
    }

    public function test_member_cannot_change_account_status(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'account_status' => 'suspended',
                'preferences' => [
                    'marketing' => ['email' => false],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'account_status' => 'active',
        ]);
    }
}

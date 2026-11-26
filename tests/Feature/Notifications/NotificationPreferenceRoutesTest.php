<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferenceRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_preference_routes_work(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->getJson('/account/notification-preferences')
            ->assertOk();

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'marketing' => ['email' => false],
                ],
            ])
            ->assertOk();
    }
}

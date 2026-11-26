<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferenceValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_category_is_rejected(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'admin_alerts' => ['email' => true],
                ],
            ])
            ->assertUnprocessable();
    }

    public function test_unknown_channel_is_rejected(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'marketing' => ['sms' => true],
                ],
            ])
            ->assertUnprocessable();
    }

    public function test_non_boolean_value_is_rejected(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/notification-preferences', [
                'preferences' => [
                    'marketing' => ['email' => 'yes'],
                ],
            ])
            ->assertUnprocessable();
    }
}

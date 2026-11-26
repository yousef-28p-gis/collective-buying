<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferenceDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_marketing_notifications_are_disabled(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $response = $this->actingAs($user)
            ->getJson('/account/notification-preferences');

        $response->assertOk()
            ->assertJsonPath('data.marketing.email', false)
            ->assertJsonPath('data.marketing.in_app', false);
    }
}

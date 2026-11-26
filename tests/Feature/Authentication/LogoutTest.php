<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class LogoutTest extends AuthenticationTestCase
{
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        $this->actingAs($user, 'web');

        $this->postJson('/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertGuest('web');
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/logout')->assertUnauthorized();
    }
}

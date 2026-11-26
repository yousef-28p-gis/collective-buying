<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class CurrentUserTest extends AuthenticationTestCase
{
    public function test_authenticated_user_can_read_own_profile(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        $this->actingAs($user, 'web');

        $this->getJson('/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.account_status', 'active');
    }

    public function test_guest_cannot_read_profile(): void
    {
        $this->getJson('/me')->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class LoginTest extends AuthenticationTestCase
{
    public function test_active_user_can_login(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'password' => 'password',
        ]);

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }
}

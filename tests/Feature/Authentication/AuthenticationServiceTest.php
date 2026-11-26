<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthenticationServiceTest extends AuthenticationTestCase
{
    public function test_inactive_account_cannot_login(): void
    {
        $user = User::factory()->create([
            'account_status' => 'pending',
            'password' => 'password',
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_login_updates_last_login_timestamp(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'password' => 'password',
            'last_login_at' => null,
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertNotNull(
            $user->fresh()->last_login_at
        );
    }
}

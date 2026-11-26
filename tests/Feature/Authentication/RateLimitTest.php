<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class RateLimitTest extends AuthenticationTestCase
{
    public function test_login_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertStatus(429);
    }
}

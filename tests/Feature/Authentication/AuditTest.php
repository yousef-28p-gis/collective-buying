<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class AuditTest extends AuthenticationTestCase
{
    public function test_successful_login_is_audited(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'password' => 'password',
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'identity.login.succeeded',
            'actor_id' => $user->id,
        ]);
    }

    public function test_failed_login_is_audited(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'identity.login.failed',
        ]);
    }
}

<?php

namespace Tests\Feature\Authentication;

use App\Models\User;

class AccountStatusMiddlewareTest extends AuthenticationTestCase
{
    public function test_pending_account_is_denied(): void
    {
        $user = User::factory()->create([
            'account_status' => 'pending',
        ]);

        $this->actingAs($user, 'web');

        $this->getJson('/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_NOT_ACTIVE');

        $this->assertGuest('web');
    }

    public function test_suspended_account_is_denied(): void
    {
        $user = User::factory()->create([
            'account_status' => 'suspended',
        ]);

        $this->actingAs($user, 'web');

        $this->getJson('/me')->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_locked_account_is_denied(): void
    {
        $user = User::factory()->create([
            'account_status' => 'locked',
        ]);

        $this->actingAs($user, 'web');

        $this->getJson('/me')->assertForbidden();

        $this->assertGuest('web');
    }
}

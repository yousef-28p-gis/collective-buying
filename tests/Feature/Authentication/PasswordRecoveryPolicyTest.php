<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use App\Services\Identity\PasswordRecoveryPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordRecoveryPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_recover_account(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
        ]);

        $this->assertTrue(
            app(PasswordRecoveryPolicy::class)->canRecover($user)
        );
    }

    public function test_suspended_user_cannot_recover_account(): void
    {
        $user = User::factory()->create([
            'account_status' => 'suspended',
        ]);

        $this->assertFalse(
            app(PasswordRecoveryPolicy::class)->canRecover($user)
        );
    }
}

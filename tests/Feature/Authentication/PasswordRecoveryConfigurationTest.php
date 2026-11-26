<?php

namespace Tests\Feature\Authentication;

use Tests\TestCase;

class PasswordRecoveryConfigurationTest extends TestCase
{
    public function test_recovery_configuration_has_safe_defaults(): void
    {
        $this->assertTrue(
            config('password_recovery.require_strong_password')
        );

        $this->assertTrue(
            config('password_recovery.prevent_password_reuse')
        );

        $this->assertGreaterThan(
            0,
            config('password_recovery.token_expiration_minutes')
        );
    }
}

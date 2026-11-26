<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class SecurityConfigurationTest extends TestCase
{
    public function test_login_security_has_safe_defaults(): void
    {
        $this->assertGreaterThan(
            0,
            config('security.login.max_attempts')
        );

        $this->assertGreaterThan(
            0,
            config('security.login.decay_seconds')
        );

        $this->assertGreaterThan(
            0,
            config('security.login_history.retention_days')
        );
    }
}

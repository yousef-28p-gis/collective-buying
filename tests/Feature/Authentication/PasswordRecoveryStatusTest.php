<?php

namespace Tests\Feature\Authentication;

use Tests\TestCase;

class PasswordRecoveryStatusTest extends TestCase
{
    public function test_recovery_status_endpoint_works(): void
    {
        $response = $this->getJson('/password-recovery/status');

        $response->assertOk()
            ->assertJsonPath('password_recovery.enabled', true)
            ->assertJsonPath('password_recovery.requires_token', true);
    }
}

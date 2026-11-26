<?php

namespace Tests\Feature\Authentication;

use App\Services\Identity\PasswordRecoveryPolicy;
use App\Services\Security\PasswordResetAuditService;
use App\Services\Security\PasswordResetRateLimitService;
use Tests\TestCase;

class PasswordRecoveryServiceContainerTest extends TestCase
{
    public function test_recovery_services_resolve(): void
    {
        $this->assertInstanceOf(
            PasswordRecoveryPolicy::class,
            app(PasswordRecoveryPolicy::class)
        );

        $this->assertInstanceOf(
            PasswordResetAuditService::class,
            app(PasswordResetAuditService::class)
        );

        $this->assertInstanceOf(
            PasswordResetRateLimitService::class,
            app(PasswordResetRateLimitService::class)
        );
    }
}

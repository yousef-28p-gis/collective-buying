<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use App\Services\Security\PasswordResetAuditService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PasswordResetAuditTest extends TestCase
{
    public function test_password_reset_event_is_logged(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn ($message, $context) =>
                $message === 'Password recovery security event'
                && $context['event'] === 'test.reset'
            );

        app(PasswordResetAuditService::class)->record(
            'test.reset'
        );

        $this->assertTrue(true);
    }
}

<?php

namespace Tests\Feature\Authentication;

use App\Services\Security\PasswordResetRateLimitService;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordResetRateLimitTest extends TestCase
{
    public function test_email_is_not_exposed_in_rate_limit_key(): void
    {
        $service = app(PasswordResetRateLimitService::class);

        $key = $service->key('person@example.com');

        $this->assertStringNotContainsString(
            'person@example.com',
            $key
        );
    }

    public function test_rate_limit_can_be_cleared(): void
    {
        $service = app(PasswordResetRateLimitService::class);

        $service->hit('person@example.com');
        $service->clear('person@example.com');

        $this->assertFalse(
            $service->tooManyAttempts('person@example.com')
        );
    }
}

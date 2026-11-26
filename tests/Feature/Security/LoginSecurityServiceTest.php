<?php

namespace Tests\Feature\Security;

use App\Services\Security\LoginSecurityService;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginSecurityServiceTest extends TestCase
{
    public function test_login_key_is_hashed(): void
    {
        $service = app(LoginSecurityService::class);

        $key = $service->key('Person@example.com', '127.0.0.1');

        $this->assertStringStartsWith('login:', $key);
        $this->assertStringNotContainsString('Person@example.com', $key);
    }

    public function test_it_can_register_and_clear_attempts(): void
    {
        $service = app(LoginSecurityService::class);
        $key = 'test-login-security';

        $service->hit($key);

        $this->assertGreaterThanOrEqual(0, $service->availableIn($key));

        $service->clear($key);

        $this->assertFalse($service->tooManyAttempts($key));
    }
}

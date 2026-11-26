<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\LoginSecurityMiddleware;
use App\Services\Security\LoginSecurityService;
use Illuminate\Http\Request;
use Tests\TestCase;

class LoginSecurityMiddlewareTest extends TestCase
{
    public function test_request_without_email_passes_through(): void
    {
        $middleware = new LoginSecurityMiddleware();

        $response = $middleware->handle(
            Request::create('/login', 'POST'),
            fn ($request) => response('OK'),
            app(LoginSecurityService::class)
        );

        $this->assertSame('OK', $response->getContent());
    }

    public function test_limited_email_receives_429(): void
    {
        config([
            'security.login.max_attempts' => 1,
            'security.login.decay_seconds' => 900,
        ]);

        $service = app(LoginSecurityService::class);
        $key = $service->key('person@example.com', '127.0.0.1');

        $service->hit($key);

        $request = Request::create('/login', 'POST', [
            'email' => 'person@example.com',
        ], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
        ]);

        $response = app(LoginSecurityMiddleware::class)->handle(
            $request,
            fn () => response('OK'),
            $service
        );

        $this->assertSame(429, $response->getStatusCode());
    }
}

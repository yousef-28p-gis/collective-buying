<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_are_added(): void
    {
        $middleware = new SecurityHeadersMiddleware();

        $response = $middleware->handle(
            Request::create('/'),
            fn () => new Response('OK')
        );

        $this->assertSame(
            'nosniff',
            $response->headers->get('X-Content-Type-Options')
        );

        $this->assertSame(
            'DENY',
            $response->headers->get('X-Frame-Options')
        );

        $this->assertSame(
            'strict-origin-when-cross-origin',
            $response->headers->get('Referrer-Policy')
        );
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;

class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_are_added(): void
    {
        $request = Request::create('/security-test', 'GET');

        $middleware = new SecurityHeaders();

        $response = $middleware->handle(
            $request,
            fn () => response('ok')
        );

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame(
            'strict-origin-when-cross-origin',
            $response->headers->get('Referrer-Policy')
        );
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
    }
}

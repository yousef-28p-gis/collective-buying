<?php

namespace App\Services\Security;

use App\Http\Middleware\LoginSecurityMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;

final class SecurityMiddlewareRegistration
{
    public static function middleware(): array
    {
        return [
            'security.headers' => SecurityHeadersMiddleware::class,
            'security.login' => LoginSecurityMiddleware::class,
        ];
    }
}

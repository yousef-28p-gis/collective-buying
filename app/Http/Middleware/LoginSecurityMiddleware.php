<?php

namespace App\Http\Middleware;

use App\Services\Security\LoginSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoginSecurityMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        LoginSecurityService $security
    ): Response {
        $email = (string) $request->input('email', '');

        if ($email === '') {
            return $next($request);
        }

        $key = $security->key($email, (string) $request->ip());

        if ($security->tooManyAttempts($key)) {
            $seconds = $security->availableIn($key);

            return response()->json([
                'message' => 'محاولات تسجيل الدخول كثيرة. حاول لاحقاً.',
                'retry_after' => $seconds,
            ], 429)->header('Retry-After', (string) $seconds);
        }

        return $next($request);
    }
}

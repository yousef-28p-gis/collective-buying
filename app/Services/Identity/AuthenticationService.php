<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthenticationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger
    ) {}

    public function login(
        Request $request,
        string $email,
        string $password
    ): User {
        $key = $this->limiterKey($request, $email);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->auditLogger->log(
                event: 'identity.login.rate_limited'
            );

            throw new TooManyRequestsHttpException(
                RateLimiter::availableIn($key),
                'Too many login attempts.'
            );
        }

        $credentials = [
            'email' => Str::lower(trim($email)),
            'password' => $password,
        ];

        if (!Auth::guard('web')->attempt($credentials, false)) {
            RateLimiter::hit($key, 60);

            $this->auditLogger->log(
                event: 'identity.login.failed'
            );

            throw ValidationException::withMessages([
                'email' => ['The supplied credentials are invalid.'],
            ]);
        }

        $user = Auth::guard('web')->user();

        if (!$user || !$user->isActive()) {
            $userId = $user?->id;

            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            RateLimiter::hit($key, 60);

            $this->auditLogger->log(
                event: 'identity.login.denied_inactive',
                auditableType: User::class,
                auditableId: $userId,
                actorId: $userId
            );

            throw ValidationException::withMessages([
                'email' => ['The supplied credentials are invalid.'],
            ]);
        }

        $request->session()->regenerate();

        RateLimiter::clear($key);

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        $this->auditLogger->log(
            event: 'identity.login.succeeded',
            auditableType: User::class,
            auditableId: $user->id,
            actorId: $user->id
        );

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogger->log(
                event: 'identity.logout',
                auditableType: User::class,
                auditableId: $user->id,
                actorId: $user->id
            );
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Authenticate a previously verified external identity.
     * The account must already be active.
     */
    public function loginUser(Request $request, User $user): User
    {
        if (!$user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['The account is not active.'],
            ]);
        }

        Auth::guard('web')->login($user, false);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        $this->auditLogger->log(
            event: 'identity.login.succeeded',
            auditableType: User::class,
            auditableId: $user->id,
            actorId: $user->id
        );

        return $user;
    }

    private function limiterKey(Request $request, string $email): string
    {
        return Str::transliterate(
            Str::lower(trim($email)).'|'.$request->ip()
        );
    }
}

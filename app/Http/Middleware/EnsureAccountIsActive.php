<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Identity\UserSessionRevoker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function __construct(
        private readonly UserSessionRevoker $sessionRevoker
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $user->refresh();

        if ($user->account_status !== User::STATUS_ACTIVE) {

            $this->sessionRevoker->revokeFor($user);

            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if (
                $request->expectsJson()
                || $request->is('api/*')
            ) {
                return response()->json([
                    'message' => 'Your account is not active.',
                    'code' => 'ACCOUNT_NOT_ACTIVE',
                ], 403);
            }

            abort(403, 'Your account is not active.');
        }

        return $next($request);
    }
}

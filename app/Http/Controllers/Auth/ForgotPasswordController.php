<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Security\PasswordResetAuditService;
use App\Services\Security\PasswordResetRateLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function __invoke(
        ForgotPasswordRequest $request,
        PasswordResetRateLimitService $limiter,
        PasswordResetAuditService $audit
    ): JsonResponse {
        $email = mb_strtolower(trim($request->validated('email')));

        if ($limiter->tooManyAttempts($email)) {
            return response()->json([
                'message' => 'طلبات كثيرة. يرجى المحاولة لاحقاً.',
                'retry_after' => $limiter->availableIn($email),
            ], 429);
        }

        $limiter->hit($email);

        $status = Password::sendResetLink([
            'email' => $email,
        ]);

        $audit->record('password.reset_link_requested');

        // Do not reveal whether the email exists.
        return response()->json([
            'message' => 'إذا كان البريد مسجلاً، فستصلك تعليمات الاستعادة.',
        ]);
    }
}

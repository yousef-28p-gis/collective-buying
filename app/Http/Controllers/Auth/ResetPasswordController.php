<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\Identity\PasswordHistoryService;
use App\Services\Security\PasswordResetAuditService;
use App\Services\Security\PasswordResetRateLimitService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    public function __invoke(
        ResetPasswordRequest $request,
        PasswordHistoryService $history,
        PasswordResetAuditService $audit,
        PasswordResetRateLimitService $limiter
    ): JsonResponse {
        $data = $request->validated();

        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) use (
                $history,
                $audit
            ) {
                DB::transaction(function () use (
                    $user,
                    $password,
                    $history,
                    $audit
                ) {
                    $lockedUser = User::query()
                        ->lockForUpdate()
                        ->findOrFail($user->id);

                    if ($history->wasPreviouslyUsed(
                        $lockedUser,
                        $password
                    )) {
                        throw ValidationException::withMessages([
                            'password' => 'لا يمكنك استخدام كلمة مرور حالية أو سابقة.',
                        ]);
                    }

                    $oldHash = $lockedUser->getRawOriginal('password');

                    $history->remember($lockedUser, $oldHash);

                    $lockedUser->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    $audit->record(
                        'password.reset_completed',
                        $lockedUser
                    );

                    event(new PasswordReset($lockedUser));
                });
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $audit->record('password.reset_failed');

            throw ValidationException::withMessages([
                'email' => [
                    __($status),
                ],
            ]);
        }

        $limiter->clear($data['email']);

        return response()->json([
            'message' => 'تم تغيير كلمة المرور بنجاح.',
        ]);
    }
}

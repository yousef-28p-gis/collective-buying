<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (
            !config('services.google.client_id') ||
            !config('services.google.client_secret') ||
            !config('services.google.redirect')
        ) {
            return redirect()
                ->route('login')
                ->with('auth_error', 'تسجيل Google غير مهيأ بعد. يرجى المحاولة لاحقاً.');
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();

            $email = mb_strtolower(trim((string) $google->getEmail()));
            $verified = (bool) ($google->user['verified_email'] ?? false);

            if (!$email || !$verified) {
                return redirect()
                    ->route('login')
                    ->with('auth_error', 'تعذر التحقق من بريد Google الإلكتروني.');
            }

            $user = DB::transaction(function () use ($google, $email) {
                $user = User::query()
                    ->where('email', $email)
                    ->lockForUpdate()
                    ->first();

                if (!$user) {
                    $user = new User();

                    $user->forceFill([
                        'name' => $google->getName()
                            ?: $google->getNickname()
                            ?: 'عضو JAMMIBUY',
                        'email' => $email,
                        'password' => Hash::make(Str::random(64)),
                        'email_verified_at' => now(),
                        'account_status' => User::STATUS_PENDING,
                    ]);

                    $user->save();
                }

                return $user;
            });

            if (!$user->isActive()) {
                return redirect()
                    ->route('login')
                    ->with('auth_error', 'حسابك موجود ولكنه بانتظار التفعيل.');
            }

            Auth::guard('web')->login($user, false);
            request()->session()->regenerate();

            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            return redirect()->route('account.pages.profile')
                ->with('auth_success', 'تم تسجيل الدخول باستخدام Google.');
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('auth_error', 'تعذر إتمام تسجيل الدخول عبر Google. حاول مرة أخرى.');
        }
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegistrationController extends Controller
{
    public function __invoke(
        Request $request
    ): JsonResponse|RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User();

            $user->forceFill([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'account_status' => User::STATUS_PENDING,
            ]);

            $user->save();

            return $user;
        });

        $message = 'تم إنشاء حسابك بنجاح. حسابك بانتظار تفعيل الإدارة.';

        if (!$request->expectsJson()) {
            return redirect()->route('login')
                ->with('auth_success', $message);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'account_status' => $user->account_status,
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Identity\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthenticationController extends Controller
{
    public function login(
        LoginRequest $request,
        AuthenticationService $authentication
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();

        $user = $authentication->login(
            $request,
            $data['email'],
            $data['password']
        );

        $redirectUrl = $this->dashboardUrl($user);

        if (!$request->expectsJson()) {
            return redirect()->to($redirectUrl)
                ->with('auth_success', 'تم تسجيل الدخول بنجاح.');
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'redirect_url' => $redirectUrl,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'account_status' => $user->account_status,
            ],
        ]);
    }

    public function logout(
        Request $request,
        AuthenticationService $authentication
    ): JsonResponse|RedirectResponse {
        $authentication->logout($request);

        if (!$request->expectsJson()) {
            return redirect()->route('login')
                ->with('auth_success', 'Logout successful.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'account_status' => $user->account_status,
                'last_login_at' => $user->last_login_at,
            ],
        ]);
    }

    private function dashboardUrl(User $user): string
    {
        if ($user->hasPermissionTo('users.view')) {
            return url('/dashboard/pages/general');
        }

        if ($user->hasPermissionTo('accounting.view')) {
            return url('/dashboard/pages/accounting');
        }

        if ($user->hasPermissionTo('compliance.view')) {
            return url('/dashboard/pages/compliance');
        }

        if ($user->hasPermissionTo('orders.view')) {
            return url('/dashboard/pages/supplier');
        }

        return url('/dashboard/pages/member');
    }
}

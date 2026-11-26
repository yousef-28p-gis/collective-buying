<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\Identity\ChangePasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ChangePasswordController extends Controller
{
    public function __invoke(
        ChangePasswordRequest $request,
        ChangePasswordService $service
    ): JsonResponse|RedirectResponse {
        $service->change(
            $request->user(),
            $request->string('current_password')->toString(),
            $request->string('password')->toString()
        );

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم تغيير كلمة المرور بنجاح.',
            ]);
        }

        return back()->with('status', 'تم تغيير كلمة المرور بنجاح.');
    }
}

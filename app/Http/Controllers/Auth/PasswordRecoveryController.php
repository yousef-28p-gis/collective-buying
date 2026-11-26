<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PasswordRecoveryController extends Controller
{
    public function status(): JsonResponse
    {
        return response()->json([
            'password_recovery' => [
                'enabled' => true,
                'method' => 'email_token',
                'requires_token' => true,
                'requires_strong_password' => true,
            ],
        ]);
    }
}

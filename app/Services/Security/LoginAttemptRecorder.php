<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Http\Request;

class LoginAttemptRecorder
{
    public function __construct(
        private readonly LoginAttemptService $attempts,
        private readonly LoginSecurityService $security
    ) {}

    public function failed(Request $request, string $email): void
    {
        $this->attempts->record($request, $email, false);

        $this->security->hit(
            $this->security->key($email, (string) $request->ip())
        );
    }

    public function successful(
        Request $request,
        string $email,
        User $user
    ): void {
        $this->attempts->record($request, $email, true, $user);

        $this->security->clear(
            $this->security->key($email, (string) $request->ip())
        );
    }
}

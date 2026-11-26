<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class PasswordResetAuditService
{
    public function record(
        string $event,
        ?User $user = null
    ): void {
        Log::warning('Password recovery security event', [
            'event' => $event,
            'user_id' => $user?->id,
            'time' => now()->toISOString(),
        ]);
    }
}

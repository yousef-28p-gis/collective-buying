<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SuspiciousActivityService
{
    public function inspect(
        Request $request,
        ?User $user,
        string $event
    ): void {
        $metadata = [
            'event' => $event,
            'user_id' => $user?->id,
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'user_agent_hash' => hash(
                'sha256',
                (string) $request->userAgent()
            ),
            'time' => now()->toISOString(),
        ];

        Log::warning('Security activity inspection', $metadata);
    }
}

<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class SecurityEventService
{
    public function record(
        string $event,
        ?User $user = null,
        array $metadata = []
    ): void {
        Log::channel(config('logging.default'))->info(
            'Security event',
            [
                'event' => $event,
                'user_id' => $user?->id,
                'metadata' => $metadata,
                'occurred_at' => now()->toISOString(),
            ]
        );
    }
}

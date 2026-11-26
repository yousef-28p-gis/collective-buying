<?php

namespace App\Services\Identity;

use Illuminate\Support\Facades\Log;

class ProfileAuditService
{
    public function record(int $actorId, array $changedFields): void
    {
        $allowed = array_values(array_intersect(
            $changedFields,
            ['name', 'phone']
        ));

        if ($allowed === []) {
            return;
        }

        Log::info('identity.profile.changed', [
            'actor_id' => $actorId,
            'fields' => $allowed,
            'recorded_at' => now()->toIso8601String(),
        ]);
    }
}

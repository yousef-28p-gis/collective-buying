<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(
        string $event,
        ?string $auditableType = null,
        int|string|null $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $requestId = null,
        ?int $actorId = null
    ): void {
        $request = app()->bound('request') ? request() : null;

        $requestId ??= $request?->attributes->get('request_id');

        DB::table('audit_logs')->insert([
            'actor_id' => $actorId ?? Auth::id(),
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId === null
                ? null
                : (string) $auditableId,
            'old_values' => $oldValues === null
                ? null
                : json_encode($oldValues, JSON_THROW_ON_ERROR),
            'new_values' => $newValues === null
                ? null
                : json_encode($newValues, JSON_THROW_ON_ERROR),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $requestId ?? (string) Str::uuid(),
            'created_at' => now(),
        ]);
    }
}

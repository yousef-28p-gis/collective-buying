<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class FinancialAuditService
{
    /**
     * Supports both:
     *
     * New:
     * record(event, type, id, oldValues, newValues, actorId)
     *
     * Legacy:
     * record(event, type, id, actorId, reference, details)
     */
    public function record(
        string $event,
        string $auditableType,
        int|string|null $auditableId = null,
        mixed $oldValues = [],
        mixed $newValues = [],
        mixed $actorId = null,
        array $context = []
    ): void {
        if (!Schema::hasTable('audit_logs')) {
            throw new RuntimeException(
                'Financial audit table is unavailable.'
            );
        }

        /*
         * Legacy calls used:
         * record(event, type, id, actorId, reference, details)
         *
         * In this signature:
         * oldValues = actorId
         * newValues = reference
         * actorId = details
         */
        if (
            (is_int($oldValues) || $oldValues === null)
            && is_array($actorId)
        ) {
            $legacyActorId = $oldValues;
            $legacyReference = $newValues;
            $legacyDetails = $actorId;

            $oldValues = [];
            $newValues = $legacyDetails;
            $actorId = $legacyActorId;

            if (
                is_string($legacyReference)
                && $legacyReference !== ''
            ) {
                $context['reference'] = $legacyReference;
            }
        }

        if (!is_array($oldValues)) {
            $oldValues = [];
        }

        if (!is_array($newValues)) {
            $newValues = [];
        }

        if ($actorId !== null && !is_numeric($actorId)) {
            throw new RuntimeException(
                'Invalid financial audit actor ID.'
            );
        }

        if (!isset($newValues['reference']) && isset($context['reference'])) {
            $newValues['reference'] = $context['reference'];
        }

        $columns = Schema::getColumnListing('audit_logs');

        $payload = [
            'actor_id' => $actorId,
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => json_encode(
                $oldValues,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
            'new_values' => json_encode(
                $newValues,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
            'ip_address' => $context['ip_address'] ?? null,
            'user_agent' => $context['user_agent'] ?? null,
            'request_id' => $context['request_id'] ?? null,
            'created_at' => now(),
        ];

        $insert = array_intersect_key(
            $payload,
            array_flip($columns)
        );

        if (!isset($insert['event'])) {
            throw new RuntimeException(
                'audit_logs.event column is required.'
            );
        }

        DB::table('audit_logs')->insert($insert);
    }

    public function recordFinancialChange(
        string $event,
        string $type,
        int|string|null $id,
        array $before,
        array $after,
        ?int $actorId = null
    ): void {
        $this->record(
            event: $event,
            auditableType: $type,
            auditableId: $id,
            oldValues: $before,
            newValues: $after,
            actorId: $actorId
        );
    }
}

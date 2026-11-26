<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountStatusService
{
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['active', 'suspended'],
        'active' => ['suspended', 'locked'],
        'suspended' => ['active'],
        'locked' => ['active'],
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly UserSessionRevoker $sessionRevoker
    ) {}

    public function change(
        User $actor,
        User $target,
        string $newStatus
    ): void {
        if ($actor->is($target)) {
            throw new AuthorizationException(
                'Users cannot change their own account status.'
            );
        }

        if (!in_array($newStatus, [
            User::STATUS_PENDING,
            User::STATUS_ACTIVE,
            User::STATUS_SUSPENDED,
            User::STATUS_LOCKED,
        ], true)) {
            throw ValidationException::withMessages([
                'account_status' => ['Invalid account status.'],
            ]);
        }

        DB::transaction(function () use (
            $actor,
            $target,
            $newStatus
        ): void {
            $userIds = [
                (int) $actor->id,
                (int) $target->id,
            ];

            sort($userIds, SORT_NUMERIC);

            $users = User::query()
                ->whereIn('id', $userIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedActor = $users->get($actor->id);
            $lockedTarget = $users->get($target->id);

            if (!$lockedActor || !$lockedTarget) {
                throw ValidationException::withMessages([
                    'user' => ['Actor or target user does not exist.'],
                ]);
            }

            if (!$lockedActor->isActive()) {
                throw new AuthorizationException(
                    'Inactive accounts cannot change account statuses.'
                );
            }

            if (!$lockedActor->hasPermissionTo('users.update')) {
                throw new AuthorizationException(
                    'You are not authorized to change account statuses.'
                );
            }

            $oldStatus = $lockedTarget->account_status;

            if ($oldStatus === $newStatus) {
                throw ValidationException::withMessages([
                    'account_status' => [
                        'The account already has this status.',
                    ],
                ]);
            }

            $allowed = self::ALLOWED_TRANSITIONS[$oldStatus] ?? [];

            if (!in_array($newStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'account_status' => [
                        'This account status transition is not allowed.',
                    ],
                ]);
            }

            $lockedTarget->forceFill([
                'account_status' => $newStatus,
            ])->save();

            if (in_array($newStatus, [
                User::STATUS_SUSPENDED,
                User::STATUS_LOCKED,
            ], true)) {
                $this->sessionRevoker->revokeFor($lockedTarget);
            }

            $this->auditLogger->log(
                event: 'identity.account_status.changed',
                auditableType: User::class,
                auditableId: $lockedTarget->id,
                oldValues: [
                    'account_status' => $oldStatus,
                ],
                newValues: [
                    'account_status' => $newStatus,
                    'changed_by' => $lockedActor->id,
                ],
                actorId: $lockedActor->id
            );
        }, 3);
    }
}

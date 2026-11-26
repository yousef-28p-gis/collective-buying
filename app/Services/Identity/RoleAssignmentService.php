<?php

namespace App\Services\Identity;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleAssignmentService
{
    public function __construct(
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * Assign a role to a user through an authorized actor.
     */
    public function assign(
        User $actor,
        User $target,
        string $roleName
    ): void {
        if ($actor->is($target)) {
            throw new AuthorizationException(
                'Users cannot assign roles to themselves.'
            );
        }

        if ($roleName === 'super_admin') {
            throw new AuthorizationException(
                'Super administrator assignment requires a separate protected procedure.'
            );
        }

        DB::transaction(function () use (
            $actor,
            $target,
            $roleName
        ): void {

            // Lock both users in a deterministic order.
            $userIds = [
                (int) $actor->id,
                (int) $target->id,
            ];

            sort($userIds, SORT_NUMERIC);

            $lockedUsers = User::query()
                ->whereIn('id', $userIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedActor = $lockedUsers->get($actor->id);
            $lockedTarget = $lockedUsers->get($target->id);

            if (!$lockedActor || !$lockedTarget) {
                throw ValidationException::withMessages([
                    'user' => ['The actor or target user no longer exists.'],
                ]);
            }

            // Recheck account status after acquiring the lock.
            if (!$lockedActor->isActive()) {
                throw new AuthorizationException(
                    'Inactive accounts cannot assign roles.'
                );
            }

            // Recheck permission using current database state.
            if (!$lockedActor->hasPermissionTo('roles.manage')) {
                throw new AuthorizationException(
                    'You are not authorized to manage roles.'
                );
            }

            // Lock the requested role.
            $role = Role::query()
                ->where('name', $roleName)
                ->lockForUpdate()
                ->firstOrFail();

            // Check whether the target already has this role.
            $alreadyAssigned = $lockedTarget->roles()
                ->where('roles.id', $role->id)
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'role' => ['This role is already assigned.'],
                ]);
            }

            // Assign the role.
            $lockedTarget->roles()->attach($role->id, [
                'assigned_by' => $lockedActor->id,
                'assigned_at' => now(),
            ]);

            // Record the operation in the immutable audit log.
            $this->auditLogger->log(
                event: 'identity.role.assigned',
                auditableType: User::class,
                auditableId: $lockedTarget->id,
                oldValues: null,
                newValues: [
                    'role' => $role->name,
                    'assigned_by' => $lockedActor->id,
                ],
                actorId: $lockedActor->id
            );

        }, 3);
    }
}

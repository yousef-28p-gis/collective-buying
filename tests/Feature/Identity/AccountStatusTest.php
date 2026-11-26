<?php

namespace Tests\Feature\Identity;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Identity\AccountStatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $status): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'TestPassword123!',
        ]);

        $user->forceFill([
            'account_status' => $status,
        ])->save();

        return $user;
    }

    private function grantPermission(
        User $user,
        string $permission = 'users.update'
    ): void {
        $role = Role::firstOrCreate(
            ['name' => 'test_manager'],
            [
                'display_name' => 'Test Manager',
                'is_system' => false,
            ]
        );

        $permissionModel = Permission::firstOrCreate(
            ['name' => $permission],
            [
                'display_name' => 'Test Permission',
                'module' => 'testing',
            ]
        );

        $role->permissions()->syncWithoutDetaching([
            $permissionModel->id,
        ]);

        $user->roles()->syncWithoutDetaching([
            $role->id => ['assigned_at' => now()],
        ]);
    }

    public function test_authorized_user_can_activate_pending_account(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('pending');

        $this->grantPermission($actor);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );

        $this->assertSame(
            'active',
            $target->fresh()->account_status
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $actor->id,
            'event' => 'identity.account_status.changed',
            'auditable_id' => (string) $target->id,
        ]);
    }

    public function test_authorized_user_can_suspend_active_account(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('active');

        $this->grantPermission($actor);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'suspended'
        );

        $this->assertSame(
            'suspended',
            $target->fresh()->account_status
        );
    }

    public function test_authorized_user_can_lock_active_account(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('active');

        $this->grantPermission($actor);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'locked'
        );

        $this->assertSame(
            'locked',
            $target->fresh()->account_status
        );
    }

    public function test_authorized_user_can_reactivate_suspended_account(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('suspended');

        $this->grantPermission($actor);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );

        $this->assertSame(
            'active',
            $target->fresh()->account_status
        );
    }

    public function test_user_cannot_change_own_status(): void
    {
        $actor = $this->createUser('active');

        $this->grantPermission($actor);

        $this->expectException(AuthorizationException::class);

        app(AccountStatusService::class)->change(
            $actor,
            $actor,
            'suspended'
        );
    }

    public function test_user_without_permission_cannot_change_status(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('pending');

        $this->expectException(AuthorizationException::class);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );
    }

    public function test_inactive_actor_cannot_change_status(): void
    {
        $actor = $this->createUser('suspended');
        $target = $this->createUser('pending');

        $this->grantPermission($actor);

        $this->expectException(AuthorizationException::class);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );
    }

    public function test_disallowed_transition_is_rejected(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('suspended');

        $this->grantPermission($actor);

        $this->expectException(ValidationException::class);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'locked'
        );
    }

    public function test_same_status_is_rejected(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('active');

        $this->grantPermission($actor);

        $this->expectException(ValidationException::class);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );
    }

    public function test_audit_log_records_old_and_new_status(): void
    {
        $actor = $this->createUser('active');
        $target = $this->createUser('pending');

        $this->grantPermission($actor);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'active'
        );

        $record = \Illuminate\Support\Facades\DB::table('audit_logs')
            ->where('event', 'identity.account_status.changed')
            ->where('auditable_id', (string) $target->id)
            ->first();

        $this->assertNotNull($record);
        $this->assertSame($actor->id, $record->actor_id);
        $this->assertSame(
            'pending',
            json_decode($record->old_values, true)['account_status']
        );
        $this->assertSame(
            'active',
            json_decode($record->new_values, true)['account_status']
        );
    }
}

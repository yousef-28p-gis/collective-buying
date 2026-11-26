<?php

namespace Tests\Feature\Identity;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $status = 'active'): User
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

    private function grantPermission(User $user, string $permission): void
    {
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
            $role->id => [
                'assigned_at' => now(),
            ],
        ]);
    }

    public function test_inactive_user_cannot_assign_roles(): void
    {
        $actor = $this->createUser('suspended');
        $target = $this->createUser();

        Role::firstOrCreate(
            ['name' => 'operator'],
            ['display_name' => 'Operator']
        );

        $this->expectException(AuthorizationException::class);

        app(RoleAssignmentService::class)->assign(
            $actor,
            $target,
            'operator'
        );
    }

    public function test_user_without_permission_cannot_assign_roles(): void
    {
        $actor = $this->createUser();
        $target = $this->createUser();

        Role::firstOrCreate(
            ['name' => 'operator'],
            ['display_name' => 'Operator']
        );

        $this->expectException(AuthorizationException::class);

        app(RoleAssignmentService::class)->assign(
            $actor,
            $target,
            'operator'
        );
    }

    public function test_user_cannot_assign_role_to_self(): void
    {
        $actor = $this->createUser();

        $this->grantPermission($actor, 'roles.manage');

        Role::firstOrCreate(
            ['name' => 'operator'],
            ['display_name' => 'Operator']
        );

        $this->expectException(AuthorizationException::class);

        app(RoleAssignmentService::class)->assign(
            $actor,
            $actor,
            'operator'
        );
    }

    public function test_super_admin_cannot_be_assigned_through_regular_service(): void
    {
        $actor = $this->createUser();
        $target = $this->createUser();

        $this->grantPermission($actor, 'roles.manage');

        Role::firstOrCreate(
            ['name' => 'super_admin'],
            [
                'display_name' => 'Super Administrator',
                'is_system' => true,
            ]
        );

        $this->expectException(AuthorizationException::class);

        app(RoleAssignmentService::class)->assign(
            $actor,
            $target,
            'super_admin'
        );
    }

    public function test_authorized_user_can_assign_role_and_audit_is_created(): void
    {
        $actor = $this->createUser();
        $target = $this->createUser();

        $this->grantPermission($actor, 'roles.manage');

        Role::firstOrCreate(
            ['name' => 'operator'],
            ['display_name' => 'Operator']
        );

        app(RoleAssignmentService::class)->assign(
            $actor,
            $target,
            'operator'
        );

        $this->assertTrue($target->fresh()->hasRole('operator'));

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $actor->id,
            'event' => 'identity.role.assigned',
            'auditable_id' => (string) $target->id,
        ]);
    }
}

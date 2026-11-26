<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Services\Identity\AccountStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionRevocationTest extends AuthenticationTestCase
{
    public function test_suspending_user_revokes_database_sessions(): void
    {
        config(['session.driver' => 'database']);

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        $actor = User::factory()->create([
            'account_status' => 'active',
        ]);

        $target = User::factory()->create([
            'account_status' => 'active',
        ]);

        $permission = Permission::create([
            'name' => 'users.update',
            'display_name' => 'Update users',
            'module' => 'users',
        ]);

        $role = Role::create([
            'name' => 'test_account_manager',
            'display_name' => 'Test account manager',
            'is_system' => false,
        ]);

        $role->permissions()->attach($permission->id);

        $actor->roles()->attach($role->id);

        DB::table('sessions')->insert([
            'id' => 'test-session-target',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => 'test-payload',
            'last_activity' => time(),
        ]);

        app(AccountStatusService::class)->change(
            $actor,
            $target,
            'suspended'
        );

        $this->assertDatabaseMissing('sessions', [
            'id' => 'test-session-target',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'account_status' => 'suspended',
        ]);
    }
}

<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\RevokeOtherSessionsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class SessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_it_revokes_other_sessions_but_keeps_current(): void
    {
        $user = User::factory()->create();

        foreach (['current-session', 'other-session'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $user->id,
                'payload' => '',
                'last_activity' => time(),
            ]);
        }

        $count = app(RevokeOtherSessionsService::class)
            ->revokeOthers($user, 'current-session');

        $this->assertSame(1, $count);

        $this->assertDatabaseHas('sessions', [
            'id' => 'current-session',
        ]);

        $this->assertDatabaseMissing('sessions', [
            'id' => 'other-session',
        ]);
    }
}

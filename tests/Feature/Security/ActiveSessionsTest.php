<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\RevokeOtherSessionsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class ActiveSessionsTest extends TestCase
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

    public function test_session_listing_does_not_expose_raw_session_id(): void
    {
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'private-session-id',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => time(),
        ]);

        $sessions = app(RevokeOtherSessionsService::class)
            ->list($user, 'private-session-id');

        $this->assertCount(1, $sessions);
        $this->assertTrue($sessions[0]['is_current']);
        $this->assertArrayNotHasKey('id', $sessions[0]);
        $this->assertArrayHasKey('session_reference', $sessions[0]);
    }
}

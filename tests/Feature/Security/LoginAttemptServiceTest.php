<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Security\LoginAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LoginAttemptServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_failed_login_without_plain_email(): void
    {
        $request = Request::create('/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
        ]);

        app(LoginAttemptService::class)->record(
            $request,
            'person@example.com',
            false
        );

        $this->assertDatabaseHas('login_attempts', [
            'email_hash' => hash('sha256', 'person@example.com'),
            'successful' => false,
        ]);

        $this->assertDatabaseMissing('login_attempts', [
            'email_hash' => 'person@example.com',
        ]);
    }

    public function test_it_records_successful_login(): void
    {
        $user = User::factory()->create();

        $request = Request::create('/login', 'POST');

        app(LoginAttemptService::class)->record(
            $request,
            'person@example.com',
            true,
            $user
        );

        $this->assertDatabaseHas('login_attempts', [
            'user_id' => $user->id,
            'successful' => true,
        ]);
    }
}

<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Security\LoginAttemptRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LoginAttemptRecorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_attempt_is_recorded(): void
    {
        $request = Request::create('/login', 'POST');

        app(LoginAttemptRecorder::class)->failed(
            $request,
            'person@example.com'
        );

        $this->assertDatabaseHas('login_attempts', [
            'email_hash' => hash('sha256', 'person@example.com'),
            'successful' => false,
        ]);
    }

    public function test_successful_attempt_is_recorded(): void
    {
        $user = User::factory()->create();
        $request = Request::create('/login', 'POST');

        app(LoginAttemptRecorder::class)->successful(
            $request,
            'person@example.com',
            $user
        );

        $this->assertDatabaseHas('login_attempts', [
            'user_id' => $user->id,
            'successful' => true,
        ]);
    }
}

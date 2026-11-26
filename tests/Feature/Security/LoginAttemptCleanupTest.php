<?php

namespace Tests\Feature\Security;

use App\Models\LoginAttempt;
use App\Services\Security\LoginAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginAttemptCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_attempts_are_removed(): void
    {
        LoginAttempt::create([
            'email_hash' => hash('sha256', 'old@example.com'),
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'successful' => false,
            'occurred_at' => now()->subDays(100),
        ]);

        $deleted = app(LoginAttemptService::class)->cleanup(90);

        $this->assertSame(1, $deleted);
        $this->assertDatabaseCount('login_attempts', 0);
    }
}

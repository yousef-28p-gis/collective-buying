<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use App\Services\Identity\PasswordHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetHistoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_previous_password_is_rejected_by_history_service(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPassword123!'),
        ]);

        $history = app(PasswordHistoryService::class);

        $history->remember(
            $user,
            Hash::make('PreviousPassword456!')
        );

        $this->assertTrue(
            $history->wasPreviouslyUsed(
                $user,
                'PreviousPassword456!'
            )
        );
    }
}

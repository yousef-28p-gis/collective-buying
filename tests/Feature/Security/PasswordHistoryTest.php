<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\PasswordHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_remembers_a_previous_password(): void
    {
        $user = User::factory()->create();
        $service = app(PasswordHistoryService::class);

        $service->remember($user, Hash::make('OldPassword123!'));

        $this->assertDatabaseHas('password_histories', [
            'user_id' => $user->id,
        ]);
    }

    public function test_it_detects_a_previously_used_password(): void
    {
        $user = User::factory()->create();
        $service = app(PasswordHistoryService::class);

        $service->remember($user, Hash::make('OldPassword123!'));

        $this->assertTrue(
            $service->wasPreviouslyUsed($user, 'OldPassword123!')
        );
    }
}

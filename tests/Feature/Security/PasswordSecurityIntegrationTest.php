<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\ChangePasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordSecurityIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_updates_hash_and_history(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('InitialPassword123!'),
        ]);

        app(ChangePasswordService::class)->change(
            $user,
            'InitialPassword123!',
            'ReplacementPassword456!'
        );

        $user->refresh();

        $this->assertTrue(
            Hash::check(
                'ReplacementPassword456!',
                $user->getRawOriginal('password')
            )
        );

        $this->assertDatabaseHas('password_histories', [
            'user_id' => $user->id,
        ]);
    }
}

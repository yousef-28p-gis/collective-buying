<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\ChangePasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PasswordReuseTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_reuse_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPassword123!'),
        ]);

        $this->expectException(ValidationException::class);

        app(ChangePasswordService::class)->change(
            $user,
            'CurrentPassword123!',
            'CurrentPassword123!'
        );
    }

    public function test_user_cannot_reuse_previous_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPassword123!'),
        ]);

        $service = app(ChangePasswordService::class);

        $service->change(
            $user,
            'CurrentPassword123!',
            'AnotherPassword456!'
        );

        $this->expectException(ValidationException::class);

        $service->change(
            $user->fresh(),
            'AnotherPassword456!',
            'CurrentPassword123!'
        );
    }
}

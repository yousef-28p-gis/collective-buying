<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Identity\ChangePasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        app(ChangePasswordService::class)->change(
            $user,
            'OldPassword123!',
            'NewPassword456!'
        );

        $user->refresh();

        $this->assertTrue(
            Hash::check('NewPassword456!', $user->getRawOriginal('password'))
        );
    }
}

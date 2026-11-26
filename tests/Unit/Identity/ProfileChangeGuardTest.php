<?php

namespace Tests\Unit\Identity;

use App\Models\User;
use App\Services\Identity\ProfileChangeGuard;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProfileChangeGuardTest extends TestCase
{
    public function test_owner_can_update_own_profile(): void
    {
        $user = new User();
        $user->id = 15;
        $user->account_status = 'active';

        (new ProfileChangeGuard())->ensureCanUpdate($user, 15);

        $this->assertTrue(true);
    }

    public function test_owner_cannot_update_another_profile(): void
    {
        $this->expectException(ValidationException::class);

        $user = new User();
        $user->id = 15;
        $user->account_status = 'active';

        (new ProfileChangeGuard())->ensureCanUpdate($user, 16);
    }
}

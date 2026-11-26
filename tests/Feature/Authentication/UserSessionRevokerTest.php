<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use App\Services\Identity\UserSessionRevoker;

class UserSessionRevokerTest extends AuthenticationTestCase
{
    public function test_non_database_session_driver_does_not_delete_rows(): void
    {
        config(['session.driver' => 'array']);

        $user = User::factory()->create();

        $deleted = app(UserSessionRevoker::class)->revokeFor($user);

        $this->assertSame(0, $deleted);
    }
}

<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class PasswordSecurityRoutesTest extends TestCase
{
    public function test_password_and_session_routes_are_registered(): void
    {
        $this->assertNotNull(
            Route::getRoutes()->getByName('account.password.update')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('account.sessions.index')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('account.sessions.revoke')
        );
    }
}

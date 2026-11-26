<?php

namespace Tests\Feature\Authentication;

use Illuminate\Support\Facades\Route;

class AuthRoutesTest extends AuthenticationTestCase
{
    public function test_authentication_routes_are_registered(): void
    {
        $this->assertNotNull(
            Route::getRoutes()->getByName('login.store')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('logout')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('auth.me')
        );
    }

    public function test_private_routes_have_authentication_middleware(): void
    {
        $me = Route::getRoutes()->getByName('auth.me');

        $this->assertContains('auth', $me->gatherMiddleware());
        $this->assertContains('account.active', $me->gatherMiddleware());
    }
}

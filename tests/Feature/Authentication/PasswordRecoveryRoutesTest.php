<?php

namespace Tests\Feature\Authentication;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PasswordRecoveryRoutesTest extends TestCase
{
    public function test_password_recovery_routes_exist(): void
    {
        $this->assertNotNull(
            Route::getRoutes()->getByName('password.email')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('password.update')
        );

        $this->assertNotNull(
            Route::getRoutes()->getByName('password.recovery.status')
        );
    }
}

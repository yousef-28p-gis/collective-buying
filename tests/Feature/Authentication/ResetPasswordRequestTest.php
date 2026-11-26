<?php

namespace Tests\Feature\Authentication;

use App\Http\Requests\Auth\ResetPasswordRequest;
use Tests\TestCase;

class ResetPasswordRequestTest extends TestCase
{
    public function test_reset_requires_token_email_and_password(): void
    {
        $rules = (new ResetPasswordRequest())->rules();

        $this->assertArrayHasKey('token', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
    }
}

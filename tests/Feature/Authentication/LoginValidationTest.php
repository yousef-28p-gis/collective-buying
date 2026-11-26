<?php

namespace Tests\Feature\Authentication;

class LoginValidationTest extends AuthenticationTestCase
{
    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);
    }

    public function test_login_rejects_invalid_email_format(): void
    {
        $this->postJson('/login', [
            'email' => 'not-an-email',
            'password' => 'password',
        ])->assertUnprocessable()
          ->assertJsonValidationErrors(['email']);
    }
}

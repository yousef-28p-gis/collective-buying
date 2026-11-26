<?php

namespace Tests\Feature\Security;

use App\Http\Requests\Auth\ChangePasswordRequest;
use Tests\TestCase;

class PasswordValidationTest extends TestCase
{
    public function test_password_request_has_required_rules(): void
    {
        $request = new ChangePasswordRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('current_password', $rules);
        $this->assertArrayHasKey('password', $rules);
    }
}

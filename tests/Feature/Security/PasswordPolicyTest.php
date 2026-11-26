<?php

namespace Tests\Feature\Security;

use App\Rules\PasswordPolicy;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    public function test_strong_password_is_accepted(): void
    {
        $validator = Validator::make(
            ['password' => 'StrongPassword123!'],
            ['password' => [new PasswordPolicy()]]
        );

        $this->assertTrue($validator->passes());
    }

    public function test_weak_password_is_rejected(): void
    {
        $validator = Validator::make(
            ['password' => 'weak'],
            ['password' => [new PasswordPolicy()]]
        );

        $this->assertTrue($validator->fails());
    }
}

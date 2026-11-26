<?php

namespace Tests\Feature\Authentication;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use Tests\TestCase;

class ForgotPasswordRequestTest extends TestCase
{
    public function test_email_is_required(): void
    {
        $request = new ForgotPasswordRequest();

        $this->assertArrayHasKey(
            'email',
            $request->rules()
        );
    }
}

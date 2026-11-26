<?php

namespace Tests\Unit\Identity;

use App\Services\Identity\ProfileDataSanitizer;
use PHPUnit\Framework\TestCase;

class ProfileDataSanitizerTest extends TestCase
{
    public function test_only_allowed_fields_are_returned(): void
    {
        $result = (new ProfileDataSanitizer())->sanitize([
            'name' => 'Member',
            'phone' => '0599001122',
            'email' => 'new@example.com',
            'account_status' => 'active',
            'is_admin' => true,
        ]);

        $this->assertSame([
            'name' => 'Member',
            'phone' => '0599001122',
        ], $result);
    }
}

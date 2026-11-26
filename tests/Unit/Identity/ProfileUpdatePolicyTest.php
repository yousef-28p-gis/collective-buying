<?php

namespace Tests\Unit\Identity;

use App\Models\User;
use App\Services\Identity\ProfileUpdatePolicy;
use PHPUnit\Framework\TestCase;

class ProfileUpdatePolicyTest extends TestCase
{
    public function test_only_active_owner_can_update_profile(): void
    {
        $owner = new User();
        $owner->id = 10;
        $owner->account_status = 'active';

        $other = new User();
        $other->id = 11;
        $other->account_status = 'active';

        $policy = new ProfileUpdatePolicy();

        $this->assertTrue($policy->allows($owner, $owner));
        $this->assertFalse($policy->allows($owner, $other));

        $owner->account_status = 'suspended';
        $this->assertFalse($policy->allows($owner, $owner));
    }
}

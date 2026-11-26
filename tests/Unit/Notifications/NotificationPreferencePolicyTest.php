<?php

namespace Tests\Unit\Notifications;

use App\Models\User;
use App\Services\Notifications\NotificationPreferencePolicy;
use PHPUnit\Framework\TestCase;

class NotificationPreferencePolicyTest extends TestCase
{
    public function test_only_active_owner_can_update_preferences(): void
    {
        $user = new User();
        $user->id = 1;
        $user->account_status = 'active';

        $other = new User();
        $other->id = 2;
        $other->account_status = 'active';

        $policy = new NotificationPreferencePolicy();

        $this->assertTrue($policy->update($user, $user));
        $this->assertFalse($policy->update($user, $other));

        $user->account_status = 'suspended';

        $this->assertFalse($policy->update($user, $user));
    }
}

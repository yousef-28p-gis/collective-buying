<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberProfileReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_read_own_profile(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->getJson('/account/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_guest_cannot_read_profile(): void
    {
        $this->getJson('/account/profile')->assertUnauthorized();
    }
}

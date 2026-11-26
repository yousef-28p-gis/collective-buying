<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_update_name(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/profile', ['name' => 'Updated Member'])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Member',
        ]);
    }

    public function test_active_user_can_update_phone(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/profile', ['phone' => '0599001122'])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone' => '0599001122',
        ]);
    }

    public function test_duplicate_phone_is_rejected(): void
    {
        $existing = User::factory()->create([
            'phone' => '0599111222',
            'account_status' => 'active',
        ]);

        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/profile', ['phone' => $existing->phone])
            ->assertUnprocessable();
    }

    public function test_inactive_user_cannot_update_profile(): void
    {
        $user = User::factory()->create(['account_status' => 'suspended']);

        $this->actingAs($user)
            ->patchJson('/account/profile', ['name' => 'Blocked Update'])
            ->assertUnprocessable();
    }

    public function test_user_cannot_change_email_through_profile_endpoint(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $originalEmail = $user->email;

        $this->actingAs($user)
            ->patchJson('/account/profile', ['email' => 'new@example.com'])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $originalEmail,
        ]);
    }
}

<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_routes_are_registered(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->getJson('/account/profile')
            ->assertOk();

        $this->actingAs($user)
            ->patchJson('/account/profile', ['name' => 'Route Test'])
            ->assertOk();
    }
}

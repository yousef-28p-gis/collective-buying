<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_profile(): void
    {
        $this->patchJson('/account/profile', ['name' => 'No Access'])
            ->assertUnauthorized();
    }

    public function test_profile_response_does_not_expose_password(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $response = $this->actingAs($user)->getJson('/account/profile');

        $response->assertOk()
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }
}

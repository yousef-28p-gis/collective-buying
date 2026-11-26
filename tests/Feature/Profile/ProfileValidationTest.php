<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_must_be_at_least_two_characters(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->patchJson('/account/profile', ['name' => 'A'])
            ->assertUnprocessable();
    }

    public function test_unknown_fields_are_not_written(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $email = $user->email;

        $this->actingAs($user)
            ->patchJson('/account/profile', [
                'email' => 'attacker@example.com',
                'account_status' => 'active',
                'is_admin' => true,
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $email,
        ]);
    }
}

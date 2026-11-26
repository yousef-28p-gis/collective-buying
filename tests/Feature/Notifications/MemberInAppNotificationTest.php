<?php

namespace Tests\Feature\Notifications;

use App\Models\MemberInAppNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberInAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_list_own_notifications(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        MemberInAppNotification::create([
            'user_id'  => $user->id,
            'category' => 'order_updates',
            'title'    => 'Title',
            'body'     => 'Body',
        ]);

        $this->actingAs($user)
            ->getJson('/account/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_member_can_mark_own_notification_read(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $notification = MemberInAppNotification::create([
            'user_id'  => $user->id,
            'category' => 'order_updates',
            'title'    => 'Title',
            'body'     => 'Body',
        ]);

        $this->actingAs($user)
            ->patchJson('/account/notifications/'.$notification->id.'/read')
            ->assertOk();

        $this->assertDatabaseMissing('member_in_app_notifications', [
            'id'      => $notification->id,
            'read_at' => null,
        ]);
    }

    public function test_member_cannot_mark_another_users_notification_read(): void
    {
        $owner = User::factory()->create(['account_status' => 'active']);
        $other = User::factory()->create(['account_status' => 'active']);

        $notification = MemberInAppNotification::create([
            'user_id'  => $owner->id,
            'category' => 'order_updates',
            'title'    => 'Private',
            'body'     => 'Private body',
        ]);

        $this->actingAs($other)
            ->patchJson('/account/notifications/'.$notification->id.'/read')
            ->assertNotFound();

        $this->assertDatabaseHas('member_in_app_notifications', [
            'id'      => $notification->id,
            'read_at' => null,
        ]);
    }

    public function test_member_can_mark_all_notifications_read(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        foreach (range(1, 3) as $number) {
            MemberInAppNotification::create([
                'user_id'  => $user->id,
                'category' => 'order_updates',
                'title'    => "Title {$number}",
                'body'     => 'Body',
            ]);
        }

        $this->actingAs($user)
            ->patchJson('/account/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated', 3);
    }
}

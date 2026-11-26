<?php

namespace Tests\Feature\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Models\User;
use App\Services\Notifications\NotificationRecoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_in_app_delivery_is_requeued(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $delivery = MemberNotificationDelivery::create([
            'user_id' => $user->id,
            'category' => 'order_updates',
            'channel' => 'in_app',
            'idempotency_key' => 'recovery-inapp-1',
            'status' => 'processing',
            'payload' => ['title' => 'Title', 'body' => 'Body'],
            'attempts' => 1,
            'available_at' => now()->subHour(),
            'processing_started_at' => now()->subHour(),
        ]);

        $result = app(NotificationRecoveryService::class)->recover(15, 100);

        $this->assertSame(1, $result['in_app_requeued']);

        $this->assertDatabaseHas('member_notification_deliveries', [
            'id' => $delivery->id,
            'status' => 'pending',
        ]);
    }

    public function test_stale_email_is_marked_unknown_not_resent(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $delivery = MemberNotificationDelivery::create([
            'user_id' => $user->id,
            'category' => 'order_updates',
            'channel' => 'email',
            'idempotency_key' => 'recovery-email-1',
            'status' => 'processing',
            'payload' => ['title' => 'Title', 'body' => 'Body'],
            'attempts' => 1,
            'available_at' => now()->subHour(),
            'processing_started_at' => now()->subHour(),
        ]);

        $result = app(NotificationRecoveryService::class)->recover(15, 100);

        $this->assertSame(1, $result['email_marked_unknown']);

        $this->assertDatabaseHas('member_notification_deliveries', [
            'id' => $delivery->id,
            'status' => 'unknown',
        ]);
    }
}

<?php

namespace Tests\Feature\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Models\User;
use App\Services\Notifications\NotificationDeliveryProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDeliveryProcessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_in_app_delivery_creates_notification(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $delivery = MemberNotificationDelivery::create([
            'user_id'         => $user->id,
            'category'        => 'order_updates',
            'channel'         => 'in_app',
            'idempotency_key' => 'processor-test-1',
            'status'          => 'pending',
            'payload'         => ['title' => 'Test title', 'body' => 'Test body'],
            'attempts'        => 0,
            'available_at'    => now()->subMinute(),
        ]);

        $result = app(NotificationDeliveryProcessor::class)
            ->processOne($delivery->id);

        $this->assertSame('sent', $result);
        $this->assertDatabaseHas('member_in_app_notifications', [
            'user_id' => $user->id,
            'title'   => 'Test title',
        ]);
        $this->assertDatabaseHas('member_notification_deliveries', [
            'id'     => $delivery->id,
            'status' => 'sent',
        ]);
    }

    public function test_future_delivery_is_not_processed(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $delivery = MemberNotificationDelivery::create([
            'user_id'         => $user->id,
            'category'        => 'order_updates',
            'channel'         => 'in_app',
            'idempotency_key' => 'processor-test-future',
            'status'          => 'pending',
            'payload'         => ['title' => 'Future', 'body' => 'Future message'],
            'attempts'        => 0,
            'available_at'    => now()->addHour(),
        ]);

        $result = app(NotificationDeliveryProcessor::class)
            ->processOne($delivery->id);

        $this->assertSame('skipped', $result);
    }
}

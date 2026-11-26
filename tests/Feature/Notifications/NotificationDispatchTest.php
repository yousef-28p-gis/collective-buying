<?php

namespace Tests\Feature\Notifications;

use App\Models\MemberNotificationDelivery;
use App\Models\User;
use App\Services\Notifications\NotificationDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_creates_enabled_channel_deliveries(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'notification_preferences' => [
                'order_updates' => ['email' => false, 'in_app' => true],
            ],
        ]);

        $result = app(NotificationDispatchService::class)->dispatch(
            $user,
            'order_updates',
            'order-100',
            ['title' => 'Order update', 'body' => 'Your order changed.']
        );

        $this->assertCount(1, $result);
        $this->assertSame('in_app', $result[0]['channel']);
    }

    public function test_dispatch_is_idempotent(): void
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'notification_preferences' => [
                'order_updates' => ['email' => false, 'in_app' => true],
            ],
        ]);

        $service = app(NotificationDispatchService::class);
        $payload = ['title' => 'Order update', 'body' => 'Your order changed.'];

        $service->dispatch($user, 'order_updates', 'same-event', $payload);
        $service->dispatch($user, 'order_updates', 'same-event', $payload);

        $this->assertSame(
            1,
            MemberNotificationDelivery::where('user_id', $user->id)->count()
        );
    }

    public function test_inactive_user_cannot_receive_dispatch(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $user = User::factory()->create(['account_status' => 'suspended']);

        app(NotificationDispatchService::class)->dispatch(
            $user,
            'order_updates',
            'event-1',
            ['title' => 'Title', 'body' => 'Body']
        );
    }
}

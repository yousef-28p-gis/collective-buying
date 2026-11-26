<?php

namespace Tests\Feature\Notifications;

use App\Services\Notifications\NotificationIdempotencyKey;
use Tests\TestCase;

class NotificationDeliveryIdempotencyTest extends TestCase
{
    public function test_key_changes_by_channel(): void
    {
        $service = new NotificationIdempotencyKey();

        $email = $service->make(1, 'order_updates', 'email', 'event-1');
        $inApp = $service->make(1, 'order_updates', 'in_app', 'event-1');

        $this->assertNotSame($email, $inApp);
    }

    public function test_key_is_deterministic(): void
    {
        $service = new NotificationIdempotencyKey();

        $first  = $service->make(1, 'order_updates', 'email', 'event-1');
        $second = $service->make(1, 'order_updates', 'email', 'event-1');

        $this->assertSame($first, $second);
    }
}

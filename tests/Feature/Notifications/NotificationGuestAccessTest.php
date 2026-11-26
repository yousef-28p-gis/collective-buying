<?php

namespace Tests\Feature\Notifications;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationGuestAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_notifications(): void
    {
        $this->getJson('/account/notifications')->assertUnauthorized();
    }

    public function test_guest_cannot_mark_notifications_read(): void
    {
        $this->patchJson('/account/notifications/1/read')
            ->assertUnauthorized();
    }
}

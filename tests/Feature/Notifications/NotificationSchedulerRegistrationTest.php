<?php

namespace Tests\Feature\Notifications;

use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class NotificationSchedulerRegistrationTest extends TestCase
{
    public function test_notification_schedule_is_registered(): void
    {
        $events = collect(Schedule::events());

        $this->assertTrue(
            $events->contains(fn ($event) =>
                str_contains($event->command ?? '', 'notifications:process')
            )
        );

        $this->assertTrue(
            $events->contains(fn ($event) =>
                str_contains($event->command ?? '', 'notifications:recover')
            )
        );
    }
}

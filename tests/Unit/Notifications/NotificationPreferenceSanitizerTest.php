<?php

namespace Tests\Unit\Notifications;

use App\Services\Notifications\NotificationPreferenceSanitizer;
use Tests\TestCase;

class NotificationPreferenceSanitizerTest extends TestCase
{
    public function test_sanitizer_keeps_only_supported_values(): void
    {
        $result = (new NotificationPreferenceSanitizer())->sanitize([
            'marketing' => [
                'email' => false,
                'in_app' => true,
                'sms' => true,
            ],
            'unknown' => ['email' => true],
        ]);

        $this->assertSame([
            'marketing' => [
                'email' => false,
                'in_app' => true,
            ],
        ], $result);
    }
}

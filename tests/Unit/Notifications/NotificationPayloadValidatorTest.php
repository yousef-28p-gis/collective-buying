<?php

namespace Tests\Unit\Notifications;

use App\Services\Notifications\NotificationPayloadValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationPayloadValidatorTest extends TestCase
{
    public function test_valid_payload_is_accepted(): void
    {
        $result = app(NotificationPayloadValidator::class)->validate([
            'title' => 'Order update',
            'body'  => 'Your order was updated.',
        ]);

        $this->assertSame('Order update', $result['title']);
    }

    public function test_empty_title_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(NotificationPayloadValidator::class)->validate([
            'title' => '',
            'body'  => 'Message',
        ]);
    }
}

<?php

namespace Tests\Unit\Notifications;

use App\Services\Notifications\NotificationPreferenceValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationPreferenceValidatorTest extends TestCase
{
    public function test_valid_preferences_are_accepted(): void
    {
        $result = (new NotificationPreferenceValidator())->validate([
            'marketing' => ['email' => false],
        ]);

        $this->assertSame([
            'marketing' => ['email' => false],
        ], $result);
    }

    public function test_invalid_boolean_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new NotificationPreferenceValidator())->validate([
            'marketing' => ['email' => 'invalid'],
        ]);
    }
}

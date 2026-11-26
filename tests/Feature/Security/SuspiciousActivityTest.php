<?php

namespace Tests\Feature\Security;

use App\Services\Security\SuspiciousActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SuspiciousActivityTest extends TestCase
{
    public function test_it_logs_security_inspection(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn ($message, $context) =>
                $message === 'Security activity inspection'
                && $context['event'] === 'test.event'
            );

        app(SuspiciousActivityService::class)->inspect(
            Request::create('/'),
            null,
            'test.event'
        );

        $this->assertTrue(true);
    }
}

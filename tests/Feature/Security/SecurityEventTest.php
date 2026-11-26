<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Security\SecurityEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SecurityEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_security_event(): void
    {
        Log::shouldReceive('channel')
            ->once()
            ->andReturnSelf();

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($message, $context) {
                return $message === 'Security event'
                    && $context['event'] === 'test.event';
            });

        app(SecurityEventService::class)->record(
            'test.event',
            User::factory()->create(),
            ['source' => 'test']
        );

        $this->assertTrue(true);
    }
}

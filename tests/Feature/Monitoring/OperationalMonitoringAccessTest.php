<?php

namespace Tests\Feature\Monitoring;

use Tests\TestCase;

class OperationalMonitoringAccessTest extends TestCase
{
    public function test_guest_cannot_access_system_monitoring(): void
    {
        $response = $this->get('/system-monitoring');

        $this->assertNotSame(
            200,
            $response->getStatusCode()
        );
    }
}

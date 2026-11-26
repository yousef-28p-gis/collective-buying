<?php

namespace Tests\Feature\System;

use Tests\TestCase;

class GuestAccessSafetyTest extends TestCase
{
    public function test_guest_cannot_receive_success_from_sensitive_routes(): void
    {
        $routes = [
            '/dashboard/general',
            '/dashboard/accounting',
            '/dashboard/compliance',
            '/dashboard/pages/general',
            '/dashboard/pages/accounting',
            '/management/orders',
            '/management/groups',
            '/management/disputes',
            '/management/documents',
            '/management/details/orders/1',
            '/management/details/groups/1',
            '/management/disputes-control',
            '/management/disputes-page',
            '/finance/suppliers',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);

            $this->assertNotSame(
                200,
                $response->getStatusCode(),
                "Guest received HTTP 200 on {$uri}"
            );
        }
    }
}

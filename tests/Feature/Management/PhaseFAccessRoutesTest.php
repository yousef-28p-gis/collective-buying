<?php

namespace Tests\Feature\Management;

use Tests\TestCase;

class PhaseFAccessRoutesTest extends TestCase
{
    public function test_management_detail_routes_require_authentication(): void
    {
        $routes = [
            '/management/details/orders/1',
            '/management/details/groups/1',
            '/management/disputes-control',
            '/management/disputes-control/1',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $status = $response->getStatusCode();

            $this->assertNotSame(
                200,
                $status,
                "Route {$uri} returned 200 to a guest — it must be protected."
            );
        }
    }

    public function test_dispute_page_requires_authentication(): void
    {
        $response = $this->get('/management/disputes-page');
        $status = $response->getStatusCode();

        $this->assertNotSame(
            200,
            $status,
            'Dispute management page returned 200 to a guest — it must be protected.'
        );
    }
}

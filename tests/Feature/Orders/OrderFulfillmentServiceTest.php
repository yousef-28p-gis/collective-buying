<?php

namespace Tests\Feature\Orders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fulfillment_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            OrderFulfillmentService::class,
            app(OrderFulfillmentService::class)
        );
    }

    public function test_invalid_purchase_order_request_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(OrderFulfillmentService::class)->createPurchaseOrder([], 1, 'phase-c-empty');
    }

    public function test_phase_c_tables_exist(): void
    {
        foreach ([
            'supplier_purchase_orders',
            'supplier_purchase_order_items',
            'collective_order_events',
            'order_shipments',
            'order_shipment_items',
            'order_delivery_confirmations',
            'order_return_requests',
            'order_return_items',
        ] as $table) {
            $this->assertTrue(
                \Illuminate\Support\Facades\Schema::hasTable($table),
                "Missing table: {$table}"
            );
        }
    }
}

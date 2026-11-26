<?php

namespace Tests\Feature\Orders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\Orders\OrderFulfillmentControls;

class OrderFulfillmentControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            OrderFulfillmentControls::class,
            app(OrderFulfillmentControls::class)
        );
    }

    public function test_fulfillment_tables_exist(): void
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

    public function test_invalid_delivery_status_is_rejected(): void
    {
        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(OrderFulfillmentControls::class)->confirmDelivery(
            999999,
            1,
            1,
            'invalid',
            'test-invalid-delivery'
        );
    }

    public function test_empty_shipment_is_rejected(): void
    {
        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(OrderFulfillmentControls::class)->createShipment(
            999999,
            1,
            [],
            'test-empty-shipment'
        );
    }
}

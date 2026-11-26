<?php

namespace Tests\Feature\Orders;

use App\Services\Orders\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DisputeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispute_tables_exist(): void
    {
        foreach ([
            'order_disputes',
            'dispute_messages',
            'dispute_evidence',
            'dispute_status_history',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing: {$table}");
        }
    }

    public function test_service_resolves(): void
    {
        $this->assertInstanceOf(DisputeService::class, app(DisputeService::class));
    }
}

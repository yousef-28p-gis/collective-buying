<?php

namespace Tests\Feature\Operations;

use App\Services\PhaseFOperationsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseFOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_status_cannot_be_changed_to_delivered_before_shipping(): void
    {
        $this->expectException(ValidationException::class);

        app(PhaseFOperationsService::class)->updateOrderStatus(
            999999,
            'delivered',
            1
        );
    }

    public function test_invalid_order_status_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(PhaseFOperationsService::class)->updateOrderStatus(
            999999,
            'unknown_status',
            1
        );
    }

    public function test_invalid_document_decision_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(PhaseFOperationsService::class)->reviewMemberDocument(
            1,
            2,
            'anything'
        );
    }
}

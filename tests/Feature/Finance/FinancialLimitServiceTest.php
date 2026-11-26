<?php

namespace Tests\Feature\Finance;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\Finance\FinancialLimitService;
use InvalidArgumentException;

class FinancialLimitServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_and_reads_financial_limit(): void
    {
        $service = app(FinancialLimitService::class);

        $service->set('global', '*', 'wallet_deposit', '1000.0000', 'ILS');

        $service->assertWithinLimit('user', '15', 'wallet_deposit', '500.0000', 'ILS');

        $this->assertDatabaseHas('financial_limits', [
            'scope' => 'global',
            'limit_type' => 'wallet_deposit',
        ]);
    }

    public function test_it_rejects_amount_over_global_limit(): void
    {
        $service = app(FinancialLimitService::class);

        $service->set('global', '*', 'wallet_deposit', '100.0000', 'ILS');

        $this->expectException(InvalidArgumentException::class);

        $service->assertWithinLimit('user', '15', 'wallet_deposit', '101.0000', 'ILS');
    }

    public function test_it_records_daily_counters(): void
    {
        $service = app(FinancialLimitService::class);

        $service->recordDaily('wallet:10', '10.0000');
        $service->recordDaily('wallet:10', '20.0000');

        $this->assertDatabaseHas('financial_daily_counters', [
            'counter_key' => 'wallet:10',
            'operation_count' => 2,
        ]);
    }
}

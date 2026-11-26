<?php

namespace Tests\Feature\Finance;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\Finance\FinancialPeriodService;
use InvalidArgumentException;

class FinancialPeriodServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_opens_a_financial_period(): void
    {
        $period = app(FinancialPeriodService::class)->open(
            'November 2026',
            '2026-11-01',
            '2026-11-30'
        );

        $this->assertSame('open', $period->status);
    }

    public function test_it_rejects_overlapping_periods(): void
    {
        $service = app(FinancialPeriodService::class);

        $service->open('Period A', '2026-11-01', '2026-11-30');

        $this->expectException(InvalidArgumentException::class);

        $service->open('Period B', '2026-11-15', '2026-12-15');
    }

    public function test_it_rejects_invalid_date_range(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(FinancialPeriodService::class)->open(
            'Invalid',
            '2026-12-31',
            '2026-11-01'
        );
    }
}

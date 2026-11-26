<?php

namespace Tests\Feature\Finance;

use App\Services\Finance\FinancialIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialIntegrityServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_integrity_service_returns_all_checks(): void
    {
        $result = app(FinancialIntegrityService::class)->inspect();

        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('healthy', $result);
        $this->assertArrayHasKey('checks', $result);
        $this->assertArrayHasKey('failures', $result);

        $checks = $result['checks'];
        $this->assertArrayHasKey('wallets_table', $checks);
        $this->assertArrayHasKey('journal_entries_table', $checks);
        $this->assertArrayHasKey('journal_entry_lines_table', $checks);
        $this->assertArrayHasKey('negative_wallet_balances', $checks);
        $this->assertArrayHasKey('unbalanced_journal_entries', $checks);
        $this->assertArrayHasKey('supplier_payables', $checks);
        $this->assertArrayHasKey('platform_commissions', $checks);
        $this->assertArrayHasKey('financial_refunds', $checks);
        $this->assertArrayHasKey('financial_withdrawal_requests', $checks);
    }

    public function test_fresh_database_is_healthy(): void
    {
        $result = app(FinancialIntegrityService::class)->inspect();

        $this->assertSame('healthy', $result['status']);
        $this->assertTrue($result['healthy']);
        $this->assertEmpty($result['failures']);
    }
}

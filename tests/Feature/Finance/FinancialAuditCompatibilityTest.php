<?php

namespace Tests\Feature\Finance;

use App\Services\Finance\FinancialIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAuditCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_audit_signature_is_supported(): void
    {
        $audit = app(\App\Services\Finance\FinancialAuditService::class);

        $audit->record(
            event: 'test.event',
            auditableType: 'App\\Models\\FinancialPeriod',
            auditableId: 1,
            oldValues: [],
            newValues: ['status' => 'open'],
            actorId: null,
        );

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'test.event',
            'auditable_type' => 'App\\Models\\FinancialPeriod',
        ]);
    }

    public function test_named_audit_signature_is_supported(): void
    {
        $audit = app(\App\Services\Finance\FinancialAuditService::class);

        $audit->recordFinancialChange(
            event: 'test.named',
            type: 'App\\Models\\FinancialPeriod',
            id: 2,
            before: ['status' => 'closed'],
            after: ['status' => 'open'],
            actorId: null,
        );

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'test.named',
        ]);
    }

    public function test_financial_integrity_run_alias_matches_inspect(): void
    {
        $service = app(FinancialIntegrityService::class);

        $inspect = $service->inspect();
        $run = $service->run();

        // remove volatile key before comparison
        unset($inspect['checked_at'], $run['checked_at']);

        $this->assertSame($inspect, $run);
    }
}

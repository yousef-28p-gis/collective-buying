<?php

namespace Tests\Feature\Security;

use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    public function test_audit_logger_creates_records(): void
    {
        DB::beginTransaction();

        try {
            $requestId = (string) Str::uuid();

            app(AuditLogger::class)->log(
                event: 'test.audit.record',
                auditableType: 'Test',
                auditableId: 100,
                oldValues: ['status' => 'pending'],
                newValues: ['status' => 'created'],
                requestId: $requestId
            );

            $record = DB::table('audit_logs')
                ->where('request_id', $requestId)
                ->first();

            $this->assertNotNull($record);
            $this->assertSame('test.audit.record', $record->event);
            $this->assertSame('Test', $record->auditable_type);
            $this->assertSame('100', (string) $record->auditable_id);

            $this->assertSame(
                ['status' => 'pending'],
                json_decode($record->old_values, true)
            );

            $this->assertSame(
                ['status' => 'created'],
                json_decode($record->new_values, true)
            );

        } finally {
            DB::rollBack();
        }
    }

    public function test_audit_logs_cannot_be_updated(): void
    {
        DB::beginTransaction();

        try {
            $id = DB::table('audit_logs')->insertGetId([
                'event' => 'test.immutable.update',
                'created_at' => now(),
            ]);

            try {
                DB::table('audit_logs')
                    ->where('id', $id)
                    ->update(['event' => 'changed']);

                $this->fail('Audit log update was unexpectedly allowed.');

            } catch (QueryException $exception) {
                $this->assertStringContainsString(
                    'Audit logs are immutable',
                    $exception->getMessage()
                );
            }

        } finally {
            DB::rollBack();
        }
    }

    public function test_audit_logs_cannot_be_deleted(): void
    {
        DB::beginTransaction();

        try {
            $id = DB::table('audit_logs')->insertGetId([
                'event' => 'test.immutable.delete',
                'created_at' => now(),
            ]);

            try {
                DB::table('audit_logs')
                    ->where('id', $id)
                    ->delete();

                $this->fail('Audit log deletion was unexpectedly allowed.');

            } catch (QueryException $exception) {
                $this->assertStringContainsString(
                    'Audit logs are immutable',
                    $exception->getMessage()
                );
            }

        } finally {
            DB::rollBack();
        }
    }
}

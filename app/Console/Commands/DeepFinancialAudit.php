<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class DeepFinancialAudit extends Command
{
    protected $signature = 'system:deep-financial-audit';

    protected $description = 'Read-only detailed accounting integrity audit';

    public function handle(): int
    {
        try {
            $tables = DB::select("
                SELECT table_name
                FROM information_schema.tables
                WHERE table_schema = current_schema()
            ");

            $available = array_map(
                fn ($row) => $row->table_name,
                $tables
            );

            $required = [
                'journal_entries',
                'journal_entry_lines',
            ];

            foreach ($required as $table) {
                if (!in_array($table, $available, true)) {
                    throw new \RuntimeException(
                        "Required financial table missing: {$table}"
                    );
                }
            }

            $columns = DB::select("
                SELECT table_name, column_name
                FROM information_schema.columns
                WHERE table_schema = current_schema()
                AND table_name IN ('journal_entries', 'journal_entry_lines')
            ");

            $columnMap = [];

            foreach ($columns as $column) {
                $columnMap[$column->table_name][] = $column->column_name;
            }

            foreach ([
                'journal_entries' => ['id', 'status'],
                'journal_entry_lines' => [
                    'journal_entry_id',
                    'debit',
                    'credit',
                ],
            ] as $table => $requiredColumns) {
                foreach ($requiredColumns as $column) {
                    if (!in_array($column, $columnMap[$table] ?? [], true)) {
                        throw new \RuntimeException(
                            "Required column missing: {$table}.{$column}"
                        );
                    }
                }
            }

            $unbalanced = DB::select("
                SELECT
                    je.id,
                    je.status,
                    COALESCE(SUM(jel.debit), 0) AS total_debit,
                    COALESCE(SUM(jel.credit), 0) AS total_credit
                FROM journal_entries je
                LEFT JOIN journal_entry_lines jel
                    ON jel.journal_entry_id = je.id
                WHERE je.status = 'posted'
                GROUP BY je.id, je.status
                HAVING
                    COUNT(jel.id) < 2
                    OR ABS(
                        COALESCE(SUM(jel.debit), 0)
                        -
                        COALESCE(SUM(jel.credit), 0)
                    ) > 0.000001
            ");

            $invalidLines = DB::select("
                SELECT id, journal_entry_id, debit, credit
                FROM journal_entry_lines
                WHERE debit < 0
                   OR credit < 0
                   OR (debit > 0 AND credit > 0)
                   OR (debit = 0 AND credit = 0)
            ");

            $missingEntries = DB::select("
                SELECT jel.id, jel.journal_entry_id
                FROM journal_entry_lines jel
                LEFT JOIN journal_entries je
                    ON je.id = jel.journal_entry_id
                WHERE je.id IS NULL
            ");

            $duplicateIdempotency = [];

            if (in_array('idempotency_key', $columnMap['journal_entries'] ?? [], true)) {
                $duplicateIdempotency = DB::select("
                    SELECT idempotency_key, COUNT(*) AS occurrences
                    FROM journal_entries
                    WHERE idempotency_key IS NOT NULL
                    GROUP BY idempotency_key
                    HAVING COUNT(*) > 1
                ");
            }

            $checks = [
                'unbalanced_posted_entries' => count($unbalanced),
                'invalid_journal_lines' => count($invalidLines),
                'orphan_journal_lines' => count($missingEntries),
                'duplicate_idempotency_keys' => count($duplicateIdempotency),
            ];

            $failed = array_sum($checks);

            $report = [
                'created_at' => now()->toIso8601String(),
                'status' => $failed === 0 ? 'passed' : 'failed',
                'checks' => $checks,
                'samples' => [
                    'unbalanced_entries' => array_slice($unbalanced, 0, 50),
                    'invalid_lines' => array_slice($invalidLines, 0, 50),
                    'orphan_lines' => array_slice($missingEntries, 0, 50),
                    'duplicate_keys' => array_slice($duplicateIdempotency, 0, 50),
                ],
                'read_only' => true,
            ];

            $directory = storage_path('app/final-audit');

            File::ensureDirectoryExists($directory);

            $path = $directory . '/deep-financial-' .
                now()->format('Ymd-His') . '.json';

            File::put(
                $path,
                json_encode(
                    $report,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_PARTIAL_OUTPUT_ON_ERROR
                )
            );

            $this->table(
                ['Check', 'Problems'],
                collect($checks)->map(
                    fn ($value, $key) => [$key, $value]
                )->values()->all()
            );

            $this->info("Financial audit report: {$path}");

            return $failed === 0 ? self::SUCCESS : self::FAILURE;

        } catch (Throwable $e) {
            report($e);

            $this->error('Financial audit failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class FinancialDuplicateAudit extends Command
{
    protected $signature = 'system:financial-duplicate-audit';

    protected $description = 'Inspect duplicate financial idempotency keys';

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

            $targets = [
                'wallet_transactions',
                'payment_transactions',
                'journal_entries',
                'financial_withdrawal_requests',
                'financial_refunds',
                'supplier_payables',
                'platform_commissions',
            ];

            $results = [];
            $total = 0;

            foreach ($targets as $table) {
                if (!in_array($table, $available, true)) {
                    $results[$table] = [
                        'status' => 'table_missing',
                        'duplicates' => 0,
                    ];

                    continue;
                }

                $columns = DB::select(
                    "
                    SELECT column_name
                    FROM information_schema.columns
                    WHERE table_schema = current_schema()
                    AND table_name = ?
                    ",
                    [$table]
                );

                $columnNames = array_map(
                    fn ($row) => $row->column_name,
                    $columns
                );

                if (!in_array('idempotency_key', $columnNames, true)) {
                    $results[$table] = [
                        'status' => 'key_column_missing',
                        'duplicates' => 0,
                    ];

                    continue;
                }

                $duplicates = DB::select(
                    "
                    SELECT idempotency_key, COUNT(*) AS occurrences
                    FROM {$table}
                    WHERE idempotency_key IS NOT NULL
                    GROUP BY idempotency_key
                    HAVING COUNT(*) > 1
                    LIMIT 100
                    "
                );

                $count = count($duplicates);
                $total += $count;

                $results[$table] = [
                    'status' => $count === 0 ? 'passed' : 'duplicates_found',
                    'duplicates' => $count,
                    'samples' => $duplicates,
                ];
            }

            $report = [
                'created_at' => now()->toIso8601String(),
                'status' => $total === 0 ? 'passed' : 'review_required',
                'total_duplicate_groups' => $total,
                'tables' => $results,
                'read_only' => true,
            ];

            $directory = storage_path('app/final-audit');

            File::ensureDirectoryExists($directory);

            $path = $directory . '/financial-duplicates-' .
                now()->format('Ymd-His') . '.json';

            File::put(
                $path,
                json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );

            $this->info("Duplicate audit report: {$path}");

            $this->table(
                ['Table', 'Status', 'Duplicate groups'],
                collect($results)->map(
                    fn ($row, $table) => [
                        $table,
                        $row['status'],
                        $row['duplicates'],
                    ]
                )->values()->all()
            );

            return $total === 0 ? self::SUCCESS : self::FAILURE;

        } catch (Throwable $e) {
            report($e);

            $this->error('Duplicate audit failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}

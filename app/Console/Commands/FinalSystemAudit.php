<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use Throwable;

class FinalSystemAudit extends Command
{
    protected $signature = 'system:final-audit';
    protected $description = 'Read-only G2-G6 system audit';

    private array $checks = [];

    private function record(
        string $category,
        string $name,
        string $status,
        mixed $details = null
    ): void {
        $this->checks[] = [
            'category' => $category,
            'check' => $name,
            'status' => $status,
            'details' => $details,
        ];
    }

    private function runCheck(
        string $category,
        string $name,
        callable $callback
    ): void {
        try {
            $result = $callback();

            $this->record(
                $category,
                $name,
                'PASS',
                $result
            );
        } catch (Throwable $e) {
            $this->record(
                $category,
                $name,
                'REVIEW',
                $e->getMessage()
            );
        }
    }

    private function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }

    private function hasColumn(string $table, string $column): bool
    {
        return $this->hasTable($table)
            && Schema::hasColumn($table, $column);
    }

    private function countStatus(
        string $table,
        array $statuses
    ): int {
        if (!$this->hasColumn($table, 'status')) {
            return 0;
        }

        return DB::table($table)
            ->whereIn('status', $statuses)
            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | G2 - Security
    |--------------------------------------------------------------------------
    */

    private function securityAudit(): void
    {
        $this->runCheck('G2', 'Application debug mode', function () {
            return [
                'debug' => config('app.debug'),
                'environment' => app()->environment(),
                'note' => 'Debug must be false in production.',
            ];
        });

        $this->runCheck('G2', 'Application key configured', function () {
            if (!config('app.key')) {
                throw new \RuntimeException('APP_KEY is missing.');
            }

            return 'Application key is configured.';
        });

        $this->runCheck('G2', 'Sensitive route middleware', function () {
            $sensitive = [
                'management',
                'finance',
                'accounting',
                'wallet',
                'withdraw',
                'payment',
                'dashboard',
                'supplier',
            ];

            $findings = [];

            foreach (Route::getRoutes() as $route) {
                $uri = strtolower($route->uri());

                $matched = false;

                foreach ($sensitive as $word) {
                    if (str_contains($uri, $word)) {
                        $matched = true;
                        break;
                    }
                }

                if (!$matched) {
                    continue;
                }

                $middleware = $route->gatherMiddleware();

                $hasAuth = false;

                foreach ($middleware as $item) {
                    if (
                        $item === 'auth' ||
                        str_starts_with($item, 'auth:')
                    ) {
                        $hasAuth = true;
                    }
                }

                if (!$hasAuth) {
                    $findings[] = [
                        'method' => implode('|', $route->methods()),
                        'uri' => $route->uri(),
                        'middleware' => $middleware,
                    ];
                }
            }

            if ($findings) {
                throw new \RuntimeException(
                    json_encode($findings, JSON_UNESCAPED_UNICODE)
                );
            }

            return 'No sensitive route without authentication was detected by this heuristic.';
        });

        $this->runCheck('G2', 'CSRF middleware registration', function () {
            $middleware = app('router')->getMiddleware();

            return [
                'web_middleware_group' => app('router')
                    ->getMiddlewareGroups()['web'] ?? [],
                'csrf_aliases' => array_filter(
                    array_keys($middleware),
                    fn ($name) => str_contains(
                        strtolower($name),
                        'csrf'
                    )
                ),
            ];
        });

        $this->runCheck('G2', 'Password reset infrastructure', function () {
            return [
                'users_table' => $this->hasTable('users'),
                'password_reset_tokens' => $this->hasTable(
                    'password_reset_tokens'
                ),
            ];
        });

        $this->runCheck('G2', 'Audit log structure', function () {
            if (!$this->hasTable('audit_logs')) {
                throw new \RuntimeException('audit_logs is missing.');
            }

            $columns = Schema::getColumnListing('audit_logs');

            $required = [
                'actor_id',
                'event',
                'created_at',
            ];

            $missing = array_values(array_diff($required, $columns));

            if ($missing) {
                throw new \RuntimeException(
                    'Missing columns: ' . implode(', ', $missing)
                );
            }

            return [
                'columns' => $columns,
                'records' => DB::table('audit_logs')->count(),
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | G3 - Financial Integrity
    |--------------------------------------------------------------------------
    */

    private function financialAudit(): void
    {
        $this->runCheck('G3', 'Financial core tables', function () {
            $tables = [
                'wallets',
                'wallet_transactions',
                'payment_transactions',
                'journal_entries',
                'journal_entry_lines',
                'ledger_accounts',
                'financial_periods',
                'financial_refunds',
                'financial_withdrawal_requests',
                'supplier_payables',
                'platform_commissions',
            ];

            $result = [];

            foreach ($tables as $table) {
                $result[$table] = $this->hasTable($table);
            }

            return $result;
        });

        $this->runCheck('G3', 'Posted journal entries balance', function () {
            if (
                !$this->hasTable('journal_entries') ||
                !$this->hasTable('journal_entry_lines')
            ) {
                throw new \RuntimeException(
                    'Journal tables are missing.'
                );
            }

            $entries = DB::table('journal_entries')
                ->where('status', 'posted')
                ->select('id')
                ->get();

            $unbalanced = [];

            foreach ($entries as $entry) {
                $totals = DB::table('journal_entry_lines')
                    ->where('journal_entry_id', $entry->id)
                    ->selectRaw(
                        'COALESCE(SUM(debit), 0) AS debit_total'
                    )
                    ->selectRaw(
                        'COALESCE(SUM(credit), 0) AS credit_total'
                    )
                    ->first();

                $debit = (float) $totals->debit_total;
                $credit = (float) $totals->credit_total;

                if (abs($debit - $credit) > 0.0001) {
                    $unbalanced[] = [
                        'entry_id' => $entry->id,
                        'debit' => $debit,
                        'credit' => $credit,
                    ];
                }
            }

            if ($unbalanced) {
                throw new \RuntimeException(
                    json_encode($unbalanced)
                );
            }

            return [
                'posted_entries_checked' => $entries->count(),
                'unbalanced_entries' => 0,
            ];
        });

        $this->runCheck('G3', 'Idempotency duplicate scan', function () {
            $tables = [
                'wallet_transactions',
                'payment_transactions',
                'journal_entries',
                'financial_refunds',
                'financial_withdrawal_requests',
            ];

            $result = [];

            foreach ($tables as $table) {
                if (!$this->hasColumn($table, 'idempotency_key')) {
                    $result[$table] = 'not applicable';
                    continue;
                }

                $duplicates = DB::table($table)
                    ->select('idempotency_key')
                    ->whereNotNull('idempotency_key')
                    ->groupBy('idempotency_key')
                    ->havingRaw('COUNT(*) > 1')
                    ->count();

                $result[$table] = $duplicates;
            }

            return $result;
        });

        $this->runCheck('G3', 'Financial pending operations', function () {
            $tables = [
                'payment_transactions',
                'financial_refunds',
                'financial_withdrawal_requests',
            ];

            $result = [];

            foreach ($tables as $table) {
                if (!$this->hasTable($table)) {
                    $result[$table] = 'missing';
                    continue;
                }

                $result[$table] = [
                    'pending' => $this->countStatus(
                        $table,
                        ['pending', 'submitted', 'under_review']
                    ),
                    'failed' => $this->countStatus(
                        $table,
                        ['failed', 'rejected']
                    ),
                ];
            }

            return $result;
        });

        $this->runCheck('G3', 'Financial period consistency', function () {
            if (!$this->hasTable('financial_periods')) {
                throw new \RuntimeException(
                    'financial_periods table missing.'
                );
            }

            $periods = DB::table('financial_periods')
                ->orderBy('starts_on')
                ->get();

            $overlaps = [];

            for ($i = 0; $i < $periods->count(); $i++) {
                for ($j = $i + 1; $j < $periods->count(); $j++) {
                    $a = $periods[$i];
                    $b = $periods[$j];

                    if (
                        $a->ends_on >= $b->starts_on &&
                        $b->ends_on >= $a->starts_on
                    ) {
                        $overlaps[] = [
                            'period_a' => $a->id,
                            'period_b' => $b->id,
                        ];
                    }
                }
            }

            if ($overlaps) {
                throw new \RuntimeException(
                    json_encode($overlaps)
                );
            }

            return [
                'periods' => $periods->count(),
                'overlaps' => 0,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | G4 - Operational Integrity
    |--------------------------------------------------------------------------
    */

    private function operationsAudit(): void
    {
        $this->runCheck('G4', 'Order references', function () {
            if (!$this->hasTable('collective_orders')) {
                throw new \RuntimeException(
                    'collective_orders missing.'
                );
            }

            $result = [
                'orders' => DB::table('collective_orders')->count(),
            ];

            if ($this->hasTable('collective_order_items')) {
                $result['items'] = DB::table(
                    'collective_order_items'
                )->count();
            }

            return $result;
        });

        $this->runCheck('G4', 'Order amount consistency', function () {
            if (
                !$this->hasTable('collective_orders') ||
                !$this->hasColumn('collective_orders', 'subtotal') ||
                !$this->hasColumn('collective_orders', 'total')
            ) {
                return 'Required amount columns unavailable.';
            }

            $invalid = DB::table('collective_orders')
                ->whereRaw('subtotal < 0 OR total < 0')
                ->count();

            if ($invalid > 0) {
                throw new \RuntimeException(
                    "{$invalid} orders have negative amounts."
                );
            }

            return [
                'invalid_negative_amounts' => 0,
            ];
        });

        $this->runCheck('G4', 'Dispute infrastructure', function () {
            $tables = [
                'order_disputes',
                'dispute_messages',
                'dispute_evidence',
                'dispute_status_history',
            ];

            $result = [];

            foreach ($tables as $table) {
                $result[$table] = $this->hasTable($table);
            }

            return $result;
        });

        $this->runCheck('G4', 'Supplier financial infrastructure', function () {
            $tables = [
                'supplier_invoices',
                'supplier_invoice_payments',
                'supplier_fee_schedules',
                'supplier_statement_exports',
            ];

            $result = [];

            foreach ($tables as $table) {
                $result[$table] = $this->hasTable($table);
            }

            return $result;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | G5 - Backup readiness
    |--------------------------------------------------------------------------
    */

    private function backupAudit(): void
    {
        $this->runCheck('G5', 'Backup directory', function () {
            $directory = storage_path('app/backups');

            if (!is_dir($directory)) {
                throw new \RuntimeException(
                    'Backup directory missing.'
                );
            }

            if (!is_writable($directory)) {
                throw new \RuntimeException(
                    'Backup directory is not writable.'
                );
            }

            return [
                'path' => $directory,
                'writable' => true,
            ];
        });

        $this->runCheck('G5', 'PostgreSQL backup utilities', function () {
            $dump = trim((string) shell_exec('command -v pg_dump 2>/dev/null'));
            $restore = trim((string) shell_exec('command -v pg_restore 2>/dev/null'));

            if (!$dump || !$restore) {
                throw new \RuntimeException(
                    'pg_dump or pg_restore is unavailable.'
                );
            }

            return [
                'pg_dump' => $dump,
                'pg_restore' => $restore,
            ];
        });

        $this->runCheck('G5', 'Latest backup inventory', function () {
            $files = glob(storage_path('app/backups/*.dump')) ?: [];

            return [
                'backup_count' => count($files),
                'latest_backup' => $files
                    ? basename(end($files))
                    : null,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | G6 - Readiness report
    |--------------------------------------------------------------------------
    */

    public function handle(): int
    {
        $this->info('G2 - Security audit');
        $this->securityAudit();

        $this->info('G3 - Financial audit');
        $this->financialAudit();

        $this->info('G4 - Operations audit');
        $this->operationsAudit();

        $this->info('G5 - Backup audit');
        $this->backupAudit();

        $passed = 0;
        $review = 0;

        foreach ($this->checks as $check) {
            if ($check['status'] === 'PASS') {
                $passed++;
                $this->line(
                    "<fg=green>[PASS]</> {$check['category']} - {$check['check']}"
                );
            } else {
                $review++;
                $this->line(
                    "<fg=yellow>[REVIEW]</> {$check['category']} - {$check['check']}"
                );
                $this->line(
                    '  ' . json_encode(
                        $check['details'],
                        JSON_UNESCAPED_UNICODE
                    )
                );
            }
        }

        $report = [
            'generated_at' => now()->toIso8601String(),
            'environment' => app()->environment(),
            'passed' => $passed,
            'review' => $review,
            'checks' => $this->checks,
            'release_decision' => 'NOT_AUTOMATICALLY_APPROVED',
            'note' => 'Technical checks do not replace independent security, financial and legal review.',
        ];

        $path = storage_path(
            'app/final-audit/final-audit-' .
            now()->format('Ymd-His') .
            '.json'
        );

        file_put_contents(
            $path,
            json_encode(
                $report,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );

        $this->newLine();
        $this->info("Passed: {$passed}");
        $this->warn("Review: {$review}");
        $this->info("Report: {$path}");
        $this->warn('Release decision: NOT AUTOMATICALLY APPROVED');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Throwable;

class SystemReadinessAudit extends Command
{
    protected $signature = 'system:readiness-audit';
    protected $description = 'Read-only system readiness and integrity audit';

    private array $report = [];

    private function check(string $name, callable $callback): void
    {
        try {
            $result = $callback();

            $this->report[] = [
                'check' => $name,
                'status' => 'PASS',
                'details' => is_string($result)
                    ? $result
                    : json_encode($result, JSON_UNESCAPED_UNICODE),
            ];
        } catch (Throwable $e) {
            $this->report[] = [
                'check' => $name,
                'status' => 'REVIEW',
                'details' => $e->getMessage(),
            ];
        }
    }

    public function handle(): int
    {
        $this->info('Starting read-only readiness audit...');

        $this->check('Application environment', function () {
            return [
                'environment' => app()->environment(),
                'debug' => config('app.debug'),
            ];
        });

        $this->check('Database connection', function () {
            return DB::selectOne('SELECT current_database() AS database_name');
        });

        $this->check('Database engine', function () {
            return DB::selectOne(
                'SELECT version() AS database_version'
            )->database_version;
        });

        $this->check('Required core tables', function () {
            $tables = [
                'users',
                'roles',
                'permissions',
                'audit_logs',
                'wallets',
                'wallet_transactions',
                'payment_transactions',
                'journal_entries',
                'journal_entry_lines',
                'financial_periods',
                'collective_orders',
                'collective_order_items',
                'buying_groups',
                'buying_group_members',
                'order_disputes',
            ];

            $result = [];

            foreach ($tables as $table) {
                $result[$table] = Schema::hasTable($table);
            }

            return $result;
        });

        $this->check('Journal entry balance', function () {
            if (
                !Schema::hasTable('journal_entries') ||
                !Schema::hasTable('journal_entry_lines')
            ) {
                throw new \RuntimeException('Journal tables missing.');
            }

            $unbalanced = DB::table('journal_entries as je')
                ->join(
                    'journal_entry_lines as jel',
                    'jel.journal_entry_id',
                    '=',
                    'je.id'
                )
                ->where('je.status', 'posted')
                ->groupBy('je.id')
                ->havingRaw(
                    'ABS(SUM(jel.debit) - SUM(jel.credit)) > 0.0001'
                )
                ->count();

            if ($unbalanced > 0) {
                throw new \RuntimeException(
                    "Found {$unbalanced} unbalanced posted entries."
                );
            }

            return 'All posted journal entries are balanced.';
        });

        $this->check('Duplicate idempotency keys', function () {
            $tables = [
                'wallet_transactions',
                'payment_transactions',
                'journal_entries',
                'financial_withdrawal_requests',
                'financial_refunds',
            ];

            $result = [];

            foreach ($tables as $table) {
                if (
                    !Schema::hasTable($table) ||
                    !Schema::hasColumn($table, 'idempotency_key')
                ) {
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

        $this->check('Duplicate order numbers', function () {
            if (
                !Schema::hasTable('collective_orders') ||
                !Schema::hasColumn('collective_orders', 'order_number')
            ) {
                return 'not applicable';
            }

            return DB::table('collective_orders')
                ->select('order_number')
                ->whereNotNull('order_number')
                ->groupBy('order_number')
                ->havingRaw('COUNT(*) > 1')
                ->count();
        });

        $this->check('Audit log availability', function () {
            if (!Schema::hasTable('audit_logs')) {
                throw new \RuntimeException('audit_logs table missing.');
            }

            return [
                'total_events' => DB::table('audit_logs')->count(),
            ];
        });

        $this->check('Registered routes', function () {
            return [
                'total_routes' => count(Route::getRoutes()),
            ];
        });

        $this->check('Cache write/read', function () {
            $key = 'system_readiness_' . bin2hex(random_bytes(8));

            Cache::put($key, 'ok', 30);
            $value = Cache::get($key);
            Cache::forget($key);

            if ($value !== 'ok') {
                throw new \RuntimeException('Cache read/write failed.');
            }

            return 'Cache read/write successful.';
        });

        $this->check('Redis connection', function () {
            return Redis::connection()->ping();
        });

        $this->check('Financial periods', function () {
            if (!Schema::hasTable('financial_periods')) {
                throw new \RuntimeException('financial_periods missing.');
            }

            return [
                'period_count' => DB::table('financial_periods')->count(),
                'open_periods' => DB::table('financial_periods')
                    ->where('status', 'open')
                    ->count(),
            ];
        });

        $this->check('Pending financial operations', function () {
            $tables = [
                'payment_transactions',
                'financial_withdrawal_requests',
                'financial_refunds',
            ];

            $result = [];

            foreach ($tables as $table) {
                if (
                    !Schema::hasTable($table) ||
                    !Schema::hasColumn($table, 'status')
                ) {
                    continue;
                }

                $result[$table] = DB::table($table)
                    ->whereIn('status', [
                        'pending',
                        'submitted',
                        'under_review',
                    ])
                    ->count();
            }

            return $result;
        });

        $this->check('Production safety', function () {
            return [
                'environment' => app()->environment(),
                'debug' => config('app.debug'),
                'note' => 'Audit is read-only; no financial operations executed.',
            ];
        });

        $passed = 0;
        $review = 0;

        foreach ($this->report as $item) {
            if ($item['status'] === 'PASS') {
                $passed++;
                $this->line(
                    "<fg=green>[PASS]</> {$item['check']}"
                );
            } else {
                $review++;
                $this->line(
                    "<fg=yellow>[REVIEW]</> {$item['check']}: {$item['details']}"
                );
            }
        }

        $reportPath = storage_path(
            'app/health-reports/readiness-' . now()->format('Ymd-His') . '.json'
        );

        file_put_contents(
            $reportPath,
            json_encode(
                [
                    'generated_at' => now()->toIso8601String(),
                    'passed' => $passed,
                    'review' => $review,
                    'checks' => $this->report,
                ],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );

        $this->newLine();
        $this->info("Passed: {$passed}");
        $this->warn("Requires review: {$review}");
        $this->info("Report: {$reportPath}");

        return $review > 0 ? self::FAILURE : self::SUCCESS;
    }
}

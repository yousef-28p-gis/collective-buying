<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OperationalMonitoringService
{
    private array $results = [];

    private function add(
        string $name,
        string $status,
        mixed $details = null
    ): void {
        $this->results[] = [
            'name' => $name,
            'status' => $status,
            'details' => $details,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function check(string $name, callable $callback): void
    {
        try {
            $this->add($name, 'healthy', $callback());
        } catch (Throwable $e) {
            // لا نعرض تفاصيل الاستثناءات أو الأسرار في واجهة المراقبة.
            $this->add($name, 'unhealthy', [
                'error' => class_basename($e),
            ]);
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

    private function pendingCount(string $table): int
    {
        if (!$this->hasColumn($table, 'status')) {
            return 0;
        }

        return DB::table($table)
            ->whereIn('status', [
                'pending',
                'submitted',
                'under_review',
            ])
            ->count();
    }

    public function run(): array
    {
        $this->results = [];

        $this->check('database', function () {
            return DB::selectOne('SELECT 1 AS healthy')->healthy === 1;
        });

        $this->check('cache', function () {
            $key = 'operational_monitor_' . bin2hex(random_bytes(8));

            Cache::put($key, 'healthy', 30);

            $value = Cache::get($key);

            Cache::forget($key);

            if ($value !== 'healthy') {
                throw new \RuntimeException('Cache check failed.');
            }

            return true;
        });

        $this->check('redis', function () {
            return (string) Redis::connection()->ping();
        });

        $this->check('queue', function () {
            if (!$this->hasTable('failed_jobs')) {
                return [
                    'failed_jobs_table' => 'not configured',
                ];
            }

            return [
                'failed_jobs' => DB::table('failed_jobs')->count(),
            ];
        });

        $this->check('financial_pending_operations', function () {
            $tables = [
                'payment_transactions',
                'financial_refunds',
                'financial_withdrawal_requests',
            ];

            $counts = [];

            foreach ($tables as $table) {
                $counts[$table] = $this->hasTable($table)
                    ? $this->pendingCount($table)
                    : null;
            }

            return $counts;
        });

        $this->check('audit_logs', function () {
            if (!$this->hasTable('audit_logs')) {
                throw new \RuntimeException('Audit table unavailable.');
            }

            return [
                'records' => DB::table('audit_logs')->count(),
            ];
        });

        $this->check('storage', function () {
            $path = storage_path('app/monitoring');

            if (!is_dir($path) || !is_writable($path)) {
                throw new \RuntimeException('Storage unavailable.');
            }

            return [
                'writable' => true,
            ];
        });

        $this->check('backup_integrity', function () {
            $directory = storage_path('app/backups');
            $files = glob($directory . '/*.dump') ?: [];

            $checked = 0;
            $invalid = [];

            foreach ($files as $file) {
                $checksumFile = $file . '.sha256';

                if (!is_file($checksumFile)) {
                    $invalid[] = basename($file) . ': checksum missing';
                    continue;
                }

                $expected = trim(
                    explode(' ', trim(file_get_contents($checksumFile)))[0]
                );

                $actual = hash_file('sha256', $file);

                if (!hash_equals($expected, $actual)) {
                    $invalid[] = basename($file) . ': checksum mismatch';
                    continue;
                }

                $checked++;
            }

            if ($invalid) {
                throw new \RuntimeException(
                    count($invalid) . ' backup integrity problems.'
                );
            }

            return [
                'backup_count' => count($files),
                'verified' => $checked,
            ];
        });

        $healthy = collect($this->results)
            ->every(fn ($item) => $item['status'] === 'healthy');

        return [
            'generated_at' => now()->toIso8601String(),
            'environment' => app()->environment(),
            'overall_status' => $healthy ? 'healthy' : 'attention_required',
            'checks' => $this->results,
        ];
    }

    public function saveReport(array $report): string
    {
        $filename = 'monitor-' . now()->format('Ymd-His') . '.json';

        $path = storage_path('app/monitoring/' . $filename);

        file_put_contents(
            $path,
            json_encode(
                $report,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            LOCK_EX
        );

        return $path;
    }
}

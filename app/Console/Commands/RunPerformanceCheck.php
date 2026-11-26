<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\File;
use Throwable;

class RunPerformanceCheck extends Command
{
    protected $signature = 'system:performance-check';
    protected $description = 'Run safe read-only database, cache and Redis performance checks';

    public function handle(): int
    {
        $results = [];

        $measure = function (string $name, callable $callback) use (&$results): void {
            $started = microtime(true);

            try {
                $value = $callback();

                $results[$name] = [
                    'status' => 'healthy',
                    'duration_ms' => round((microtime(true) - $started) * 1000, 2),
                    'result' => is_scalar($value) ? $value : 'ok',
                ];
            } catch (Throwable $e) {
                $results[$name] = [
                    'status' => 'failed',
                    'duration_ms' => round((microtime(true) - $started) * 1000, 2),
                    'error' => $e->getMessage(),
                ];
            }
        };

        $measure('database_read', function () {
            return DB::selectOne('SELECT 1 AS result')->result;
        });

        $measure('cache_write_read', function () {
            $key = 'system:performance:' . bin2hex(random_bytes(8));

            Cache::put($key, 'ok', 30);

            $value = Cache::get($key);

            Cache::forget($key);

            if ($value !== 'ok') {
                throw new \RuntimeException('Cache read/write mismatch.');
            }

            return 'ok';
        });

        $measure('redis_ping', function () {
            return (string) Redis::connection()->ping();
        });

        $measure('database_connection', function () {
            return DB::connection()->getPdo() !== null ? 'connected' : 'disconnected';
        });

        $failed = collect($results)
            ->where('status', 'failed')
            ->count();

        $report = [
            'checked_at' => now()->toIso8601String(),
            'status' => $failed === 0 ? 'healthy' : 'failed',
            'failed_checks' => $failed,
            'checks' => $results,
            'note' => 'This is a component smoke test, not a load or stress test.',
        ];

        $path = storage_path(
            'app/performance/performance-' . now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($path));

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(
            ['Check', 'Status', 'Duration (ms)'],
            collect($results)->map(fn ($row, $name) => [
                $name,
                $row['status'],
                $row['duration_ms'],
            ])->values()->all()
        );

        $this->info("Performance report: {$path}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

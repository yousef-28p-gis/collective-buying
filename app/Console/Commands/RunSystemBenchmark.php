<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

class RunSystemBenchmark extends Command
{
    protected $signature = 'system:benchmark {--iterations=50}';

    protected $description = 'Run repeatable read-only system performance benchmarks';

    public function handle(): int
    {
        $iterations = max(1, min(500, (int) $this->option('iterations')));

        $tests = [
            'database_read' => function () {
                DB::selectOne('SELECT 1');
            },

            'cache_read_write' => function () {
                $key = 'benchmark:' . bin2hex(random_bytes(8));

                Cache::put($key, 'ok', 60);

                if (Cache::get($key) !== 'ok') {
                    throw new \RuntimeException('Cache verification failed.');
                }

                Cache::forget($key);
            },
        ];

        $results = [];

        foreach ($tests as $name => $test) {
            $times = [];
            $errors = [];

            for ($i = 0; $i < $iterations; $i++) {
                $start = hrtime(true);

                try {
                    $test();

                    $times[] = (hrtime(true) - $start) / 1_000_000;
                } catch (Throwable $e) {
                    $errors[] = $e->getMessage();
                }
            }

            sort($times);

            $count = count($times);

            $results[$name] = [
                'iterations' => $iterations,
                'successful' => $count,
                'failed' => count($errors),
                'average_ms' => $count
                    ? round(array_sum($times) / $count, 3)
                    : null,
                'median_ms' => $count
                    ? round($times[(int) floor(($count - 1) / 2)], 3)
                    : null,
                'p95_ms' => $count
                    ? round($times[min($count - 1, (int) ceil($count * 0.95) - 1)], 3)
                    : null,
                'errors' => array_slice($errors, 0, 5),
            ];
        }

        $failed = collect($results)
            ->sum('failed');

        $report = [
            'created_at' => now()->toIso8601String(),
            'iterations' => $iterations,
            'status' => $failed === 0 ? 'passed' : 'failed',
            'tests' => $results,
            'limitations' => [
                'This is not a concurrent load test.',
                'No financial transactions were created.',
                'No production records were modified.',
            ],
        ];

        $path = storage_path(
            'app/performance/benchmark-' . now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($path));

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(
            ['Test', 'Success', 'Failed', 'Average ms', 'P95 ms'],
            collect($results)->map(fn ($row, $name) => [
                $name,
                $row['successful'],
                $row['failed'],
                $row['average_ms'] ?? '-',
                $row['p95_ms'] ?? '-',
            ])->values()->all()
        );

        $this->info("Benchmark report: {$path}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

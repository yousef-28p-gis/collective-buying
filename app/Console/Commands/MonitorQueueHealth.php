<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class MonitorQueueHealth extends Command
{
    protected $signature = 'system:queue-health';
    protected $description = 'Inspect queue failures and pending job counts';

    public function handle(): int
    {
        $report = [
            'checked_at' => now()->toIso8601String(),
            'failed_jobs' => null,
            'pending_jobs' => null,
            'status' => 'unknown',
        ];

        try {
            $tables = DB::select("
                SELECT table_name
                FROM information_schema.tables
                WHERE table_schema = current_schema()
            ");

            $tableNames = array_map(
                fn ($row) => $row->table_name,
                $tables
            );

            if (in_array('failed_jobs', $tableNames, true)) {
                $report['failed_jobs'] = DB::table('failed_jobs')->count();
            }

            if (in_array('jobs', $tableNames, true)) {
                $report['pending_jobs'] = DB::table('jobs')->count();
            }

            $report['status'] = 'healthy';
        } catch (Throwable $e) {
            $report['status'] = 'failed';
            $report['error'] = $e->getMessage();
        }

        $path = storage_path(
            'app/monitoring/queue-' . now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($path));

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(
            ['Metric', 'Value'],
            [
                ['Status', $report['status']],
                ['Pending jobs', $report['pending_jobs'] ?? 'Unavailable'],
                ['Failed jobs', $report['failed_jobs'] ?? 'Unavailable'],
            ]
        );

        return $report['status'] === 'healthy'
            ? self::SUCCESS
            : self::FAILURE;
    }
}

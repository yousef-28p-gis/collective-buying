<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CheckReleaseReadiness extends Command
{
    protected $signature = 'system:release-gate';
    protected $description = 'Evaluate mandatory release gates before launch';

    public function handle(): int
    {
        $gates = config('release.gates', []);

        $rows = [];
        $blocked = [];

        foreach ($gates as $name => $approved) {
            $status = $approved === true ? 'APPROVED' : 'BLOCKED';

            $rows[] = [$name, $status];

            if ($approved !== true) {
                $blocked[] = $name;
            }
        }

        $monitoringFiles = File::glob(storage_path('app/monitoring/*.json'));
        $performanceFiles = File::glob(storage_path('app/performance/*.json'));
        $backupFiles = File::glob(storage_path('app/backup-verification/*.json'));
        $auditFiles = File::glob(storage_path('app/final-audit/*.json'));

        $rows[] = [
            'operational_monitoring_report',
            count($monitoringFiles) ? 'FOUND' : 'MISSING',
        ];

        $rows[] = [
            'performance_report',
            count($performanceFiles) ? 'FOUND' : 'MISSING',
        ];

        $rows[] = [
            'backup_verification_report',
            count($backupFiles) ? 'FOUND' : 'MISSING',
        ];

        $rows[] = [
            'final_system_audit_report',
            count($auditFiles) ? 'FOUND' : 'MISSING',
        ];

        if (!count($monitoringFiles)) {
            $blocked[] = 'operational_monitoring_report';
        }

        if (!count($performanceFiles)) {
            $blocked[] = 'performance_report';
        }

        if (!count($backupFiles)) {
            $blocked[] = 'backup_verification_report';
        }

        if (!count($auditFiles)) {
            $blocked[] = 'final_system_audit_report';
        }

        $report = [
            'checked_at' => now()->toIso8601String(),
            'status' => count($blocked) === 0 ? 'READY_FOR_APPROVAL' : 'BLOCKED',
            'blocked_count' => count($blocked),
            'blocked_items' => $blocked,
            'checks' => $rows,
            'warning' => 'Passing this command does not itself authorize public launch.',
        ];

        $path = storage_path(
            'app/release-gates/release-gate-' . now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($path));

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(['Requirement', 'Status'], $rows);

        $this->info("Release gate report: {$path}");

        if ($blocked !== []) {
            $this->error('RELEASE BLOCKED. Outstanding requirements:');

            foreach ($blocked as $item) {
                $this->line('- ' . $item);
            }

            return self::FAILURE;
        }

        $this->warn('Requirements are recorded. Obtain final management authorization separately.');

        return self::SUCCESS;
    }
}

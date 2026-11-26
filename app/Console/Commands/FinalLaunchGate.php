<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FinalLaunchGate extends Command
{
    protected $signature = 'system:launch-gate';

    protected $description = 'Evaluate mandatory approvals for production launch';

    public function handle(): int
    {
        $approvals = config('launch.approvals', []);

        $requiredReports = [
            'operational_monitoring' => storage_path('app/monitoring'),
            'performance' => storage_path('app/performance'),
            'financial_audit' => storage_path('app/final-audit'),
            'backup_verification' => storage_path('app/backup-verification'),
            'release_gate' => storage_path('app/release-gates'),
            'deep_financial_audit' => storage_path('app/final-audit'),
            'financial_duplicate_audit' => storage_path('app/final-audit'),
            'security_audit' => storage_path('app/security-audits'),
        ];

        $blocked = [];
        $rows = [];

        foreach ($approvals as $name => $approved) {
            $status = $approved === true ? 'APPROVED' : 'BLOCKED';

            $rows[] = [$name, $status];

            if ($approved !== true) {
                $blocked[] = $name;
            }
        }

        foreach ($requiredReports as $name => $directory) {
            $exists = File::isDirectory($directory)
                && count(File::files($directory)) > 0;

            $rows[] = [$name . '_report', $exists ? 'FOUND' : 'MISSING'];

            if (!$exists) {
                $blocked[] = $name . '_report';
            }
        }

        $report = [
            'checked_at' => now()->toIso8601String(),
            'status' => count($blocked) === 0 ? 'APPROVALS_COMPLETE' : 'BLOCKED',
            'blocked_count' => count($blocked),
            'blocked_items' => $blocked,
            'checks' => $rows,
            'warning' => 'This command does not open payment processing or authorize a public launch.',
        ];

        $path = storage_path(
            'app/release-gates/final-launch-' .
            now()->format('Ymd-His') . '.json'
        );

        File::ensureDirectoryExists(dirname($path));

        File::put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->table(['Requirement', 'Status'], $rows);

        if ($blocked !== []) {
            $this->error('LAUNCH BLOCKED.');

            foreach ($blocked as $item) {
                $this->line('- ' . $item);
            }

            return self::FAILURE;
        }

        $this->info('All configured approvals are present.');
        $this->warn('A separate authorized production release is still required.');

        return self::SUCCESS;
    }
}

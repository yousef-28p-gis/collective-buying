<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Monitoring\OperationalMonitoringService;

class RunOperationalMonitoring extends Command
{
    protected $signature = 'system:monitor';
    protected $description = 'Run operational monitoring checks';

    public function handle(
        OperationalMonitoringService $monitor
    ): int {
        $report = $monitor->run();

        $monitor->saveReport($report);

        $this->info(
            'System status: ' . $report['overall_status']
        );

        foreach ($report['checks'] as $check) {
            $color = $check['status'] === 'healthy'
                ? 'green'
                : 'red';

            $this->line(
                "<fg={$color}>[{$check['status']}]</> {$check['name']}"
            );
        }

        return $report['overall_status'] === 'healthy'
            ? self::SUCCESS
            : self::FAILURE;
    }
}

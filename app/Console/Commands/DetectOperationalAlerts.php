<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use App\Services\Monitoring\OperationalMonitoringService;
use Throwable;

class DetectOperationalAlerts extends Command
{
    protected $signature = 'system:alerts';
    protected $description = 'Detect operational incidents and record alerts';

    public function handle(OperationalMonitoringService $monitor): int
    {
        $this->info('Running operational alert detection...');

        try {
            $report = $monitor->run();

            if (!is_array($report)) {
                throw new \RuntimeException('Monitoring service returned an invalid report.');
            }

            $checks = $report['checks'] ?? [];
            $incidents = [];

            foreach ($checks as $name => $check) {
                if (!is_array($check)) {
                    continue;
                }

                $status = strtolower((string) ($check['status'] ?? 'unknown'));

                if (in_array($status, ['failed', 'critical', 'unhealthy', 'error'], true)) {
                    $incidents[] = [
                        'component' => (string) $name,
                        'status' => $status,
                        'details' => $check,
                    ];
                }
            }

            $directory = storage_path('app/monitoring/alerts');

            File::ensureDirectoryExists($directory);

            $now = now();

            $event = [
                'checked_at' => $now->toIso8601String(),
                'incident_count' => count($incidents),
                'status' => count($incidents) ? 'attention_required' : 'healthy',
                'incidents' => $incidents,
            ];

            $file = $directory . '/alerts-' . $now->format('Y-m-d') . '.json';

            $existing = [];

            if (File::exists($file)) {
                $decoded = json_decode(File::get($file), true);
                $existing = is_array($decoded) ? $decoded : [];
            }

            $existing[] = $event;

            File::put(
                $file,
                json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );

            if ($incidents !== []) {
                Cache::put('system:alerts:last_critical', $event, now()->addDay());

                $this->error(count($incidents) . ' operational incident(s) detected.');

                foreach ($incidents as $incident) {
                    $this->line(
                        $incident['component'] . ': ' . $incident['status']
                    );
                }

                return self::FAILURE;
            }

            $this->info('No operational incidents detected.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->error('Alert detection failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}

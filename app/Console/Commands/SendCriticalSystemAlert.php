<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use App\Notifications\CriticalSystemAlert;
use Throwable;

class SendCriticalSystemAlert extends Command
{
    protected $signature = 'system:send-critical-alerts';

    protected $description = 'Send deduplicated critical operational email alerts';

    public function handle(): int
    {
        if (!config('monitoring.critical_alerts_enabled', false)) {
            $this->warn('Critical email alerts are disabled.');

            return self::SUCCESS;
        }

        $email = config('monitoring.alert_email');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('MONITORING_ALERT_EMAIL is missing or invalid.');

            return self::FAILURE;
        }

        $directory = storage_path('app/monitoring/alerts');

        if (!File::isDirectory($directory)) {
            $this->info('No alerts directory exists.');

            return self::SUCCESS;
        }

        $files = File::glob($directory . '/alerts-*.json');

        $sent = 0;
        $cooldown = max(
            5,
            (int) config('monitoring.alert_cooldown_minutes', 360)
        );

        foreach ($files as $file) {
            $events = json_decode(File::get($file), true);

            if (!is_array($events)) {
                continue;
            }

            foreach ($events as $event) {
                if (($event['status'] ?? '') !== 'attention_required') {
                    continue;
                }

                foreach (($event['incidents'] ?? []) as $incident) {
                    $component = (string) ($incident['component'] ?? 'unknown');

                    $fingerprint = hash(
                        'sha256',
                        $component . '|' .
                        json_encode($incident, JSON_UNESCAPED_UNICODE)
                    );

                    $key = 'critical-alert:' . $fingerprint;

                    if (Cache::has($key)) {
                        continue;
                    }

                    try {
                        Notification::route('mail', $email)
                            ->notify(
                                new CriticalSystemAlert(
                                    $component,
                                    'A critical operational check requires attention.',
                                    $incident
                                )
                            );

                        Cache::put(
                            $key,
                            true,
                            now()->addMinutes($cooldown)
                        );

                        $sent++;
                    } catch (Throwable $e) {
                        report($e);

                        $this->error('Email delivery failed.');

                        return self::FAILURE;
                    }
                }
            }
        }

        $this->info("Notifications sent: {$sent}");

        return self::SUCCESS;
    }
}

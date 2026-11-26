<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationFailureMonitor;
use App\Services\Notifications\NotificationHealthService;
use Illuminate\Console\Command;

class NotificationHealthCommand extends Command
{
    protected $signature = 'notifications:health';

    protected $description = 'Inspect notification engine health';

    public function handle(
        NotificationHealthService $health,
        NotificationFailureMonitor $monitor
    ): int {
        $result = $health->inspect();
        $monitor->report();

        $this->line('Status: '.$result['status']);
        $this->line('Database: '.$result['database']);

        $this->table(
            ['State', 'Count'],
            collect($result['deliveries'])
                ->map(fn ($count, $state) => [$state, $count])
                ->values()
                ->all()
        );

        return $result['status'] === 'ok'
            ? self::SUCCESS
            : self::FAILURE;
    }
}

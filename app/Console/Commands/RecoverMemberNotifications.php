<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationRecoveryService;
use Illuminate\Console\Command;

class RecoverMemberNotifications extends Command
{
    protected $signature =
        'notifications:recover
        {--timeout=15 : Processing timeout in minutes}
        {--limit=200 : Maximum records to inspect}';

    protected $description =
        'Recover stale notification deliveries safely';

    public function handle(
        NotificationRecoveryService $recovery
    ): int {
        $result = $recovery->recover(
            (int) $this->option('timeout'),
            (int) $this->option('limit')
        );

        $this->table(
            ['Scanned', 'In-app requeued', 'Email unknown', 'Failed'],
            [[
                $result['scanned'],
                $result['in_app_requeued'],
                $result['email_marked_unknown'],
                $result['failed'],
            ]]
        );

        return self::SUCCESS;
    }
}

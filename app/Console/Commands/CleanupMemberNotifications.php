<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationCleanupService;
use Illuminate\Console\Command;

class CleanupMemberNotifications extends Command
{
    protected $signature =
        'notifications:cleanup {--days=180}';

    protected $description =
        'Delete old completed notification records';

    public function handle(
        NotificationCleanupService $cleanup
    ): int {
        $result = $cleanup->cleanup((int) $this->option('days'));

        $this->table(
            ['Deliveries deleted', 'Read notifications deleted'],
            [[
                $result['deliveries_deleted'],
                $result['notifications_deleted'],
            ]]
        );

        return self::SUCCESS;
    }
}

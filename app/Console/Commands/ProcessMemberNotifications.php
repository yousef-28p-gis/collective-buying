<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationDeliveryProcessor;
use Illuminate\Console\Command;

class ProcessMemberNotifications extends Command
{
    protected $signature = 'notifications:process {--limit=50}';

    protected $description = 'Process pending member notification deliveries';

    public function handle(
        NotificationDeliveryProcessor $processor
    ): int {
        $limit = (int) $this->option('limit');

        $result = $processor->processBatch($limit);

        $this->table(
            ['Selected', 'Sent', 'Failed', 'Retrying'],
            [[
                $result['selected'],
                $result['sent'],
                $result['failed'],
                $result['retrying'],
            ]]
        );

        return self::SUCCESS;
    }
}

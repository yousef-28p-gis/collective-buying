<?php

namespace App\Console\Commands;

use App\Services\CollectiveOrders\BuyingGroupLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ProcessExpiredBuyingGroups extends Command
{
    protected $signature = 'buying-groups:process-expired {--limit=100}';

    protected $description = 'Close expired buying groups safely';

    public function handle(BuyingGroupLifecycleService $service): int
    {
        if (!Schema::hasTable('buying_groups')) {
            $this->warn('Buying groups table is missing.');
            return self::SUCCESS;
        }

        $result = $service->processExpired((int) $this->option('limit'));

        $this->table(
            ['Metric', 'Count'],
            collect($result)->map(fn ($value, $key) => [$key, $value])->values()->all()
        );

        return self::SUCCESS;
    }
}

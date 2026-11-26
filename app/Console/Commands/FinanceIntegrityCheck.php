<?php

namespace App\Console\Commands;

use App\Services\Finance\FinancialIntegrityService;
use Illuminate\Console\Command;

class FinanceIntegrityCheck extends Command
{
    protected $signature = 'finance:integrity-check';
    protected $description = 'Inspect financial ledger and wallet integrity';

    public function handle(FinancialIntegrityService $service): int
    {
        $result = $service->inspect();

        $this->line('Status: ' . $result['status']);
        $this->line('Checked at: ' . $result['checked_at']);

        $this->table(
            ['Check', 'Status', 'Count/Reason'],
            collect($result['checks'])->map(fn ($value, $key) => [
                $key,
                $value['status'] ?? '-',
                $value['count'] ?? ($value['reason'] ?? ($value['exists'] ?? '-')),
            ])->values()->all()
        );

        if (!empty($result['failures'])) {
            $this->error('Failures: ' . implode(', ', array_keys($result['failures'])));
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

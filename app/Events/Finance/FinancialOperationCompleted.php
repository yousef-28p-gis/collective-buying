<?php

namespace App\Events\Finance;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FinancialOperationCompleted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $operation,
        public string $entityType,
        public int $entityId,
        public ?int $userId,
        public string $amount,
        public string $currency,
        public array $metadata = []
    ) {}
}

<?php

namespace App\Services\Finance;

use App\Models\PlatformCommission;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PlatformCommissionService
{
    public function __construct(
        private LedgerPostingService $ledger,
        private FinancialPeriodService $periods,
        private FinancialAuditService $audit
    ) {}

    public function accrue(
        string $baseAmount,
        string $rate,
        int $receivableAccountId,
        int $revenueAccountId,
        string $idempotencyKey,
        string $currency = 'ILS',
        ?int $supplierId = null,
        ?int $orderId = null,
        ?int $actorId = null,
        ?string $description = null
    ): PlatformCommission {
        foreach ([$baseAmount, $rate] as $value) {
            if (!is_numeric($value) || (float) $value < 0) {
                throw new InvalidArgumentException('Invalid commission input.');
            }
        }

        if (bccomp($baseAmount, '0', 4) <= 0 || bccomp($rate, '0', 4) <= 0 || bccomp($rate, '100', 4) > 0) {
            throw new InvalidArgumentException('Base amount must be positive and rate between 0 and 100.');
        }

        $commission = bcdiv(bcmul($baseAmount, $rate, 8), '100', 4);
        if (bccomp($commission, '0', 4) <= 0) {
            throw new InvalidArgumentException('Commission rounds to zero.');
        }

        return DB::transaction(function () use (
            $baseAmount, $rate, $commission, $receivableAccountId,
            $revenueAccountId, $idempotencyKey, $currency, $supplierId,
            $orderId, $actorId, $description
        ) {
            $existing = PlatformCommission::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Platform commission accrual',
                strtoupper($currency),
                [
                    ['account_id' => $receivableAccountId, 'debit' => $commission, 'credit' => '0'],
                    ['account_id' => $revenueAccountId, 'debit' => '0', 'credit' => $commission],
                ],
                'commission:' . $idempotencyKey,
                $actorId,
                ['supplier_id' => $supplierId, 'order_id' => $orderId]
            );

            $record = PlatformCommission::create([
                'supplier_id' => $supplierId,
                'collective_order_id' => $orderId,
                'journal_entry_id' => $entry->id,
                'reference' => 'COM-' . strtoupper(bin2hex(random_bytes(8))),
                'idempotency_key' => $idempotencyKey,
                'base_amount' => $baseAmount,
                'rate' => $rate,
                'commission_amount' => $commission,
                'currency' => strtoupper($currency),
                'status' => 'accrued',
                'recognized_at' => now(),
                'description' => $description,
            ]);

            $this->audit->record('commission_accrued', PlatformCommission::class, $record->id, $actorId, $idempotencyKey, [
                'base_amount' => $baseAmount,
                'rate' => $rate,
                'commission_amount' => $commission,
            ]);

            return $record;
        }, 3);
    }
}

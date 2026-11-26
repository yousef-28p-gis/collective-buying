<?php

namespace App\Services\Finance;

use App\Models\SupplierPayable;
use App\Models\SupplierPayablePayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SupplierPayableService
{
    public function __construct(
        private LedgerPostingService $ledger,
        private FinancialPeriodService $periods,
        private FinancialAuditService $audit
    ) {}

    public function create(
        int $supplierId,
        string $amount,
        string $currency,
        int $expenseAccountId,
        int $payableAccountId,
        string $idempotencyKey,
        ?int $actorId = null,
        ?string $dueDate = null,
        ?string $description = null
    ): SupplierPayable {
        $amount = $this->positive($amount);
        $currency = strtoupper($currency);

        return DB::transaction(function () use (
            $supplierId, $amount, $currency, $expenseAccountId,
            $payableAccountId, $idempotencyKey, $actorId, $dueDate, $description
        ) {
            $existing = SupplierPayable::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Supplier payable accrual',
                $currency,
                [
                    ['account_id' => $expenseAccountId, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $payableAccountId, 'debit' => '0', 'credit' => $amount],
                ],
                'supplier-payable:' . $idempotencyKey,
                $actorId,
                ['supplier_id' => $supplierId, 'description' => $description]
            );

            $payable = SupplierPayable::create([
                'supplier_id' => $supplierId,
                'journal_entry_id' => $entry->id,
                'reference' => 'AP-' . strtoupper(bin2hex(random_bytes(8))),
                'idempotency_key' => $idempotencyKey,
                'currency' => $currency,
                'gross_amount' => $amount,
                'paid_amount' => '0.0000',
                'status' => 'unpaid',
                'due_date' => $dueDate,
                'description' => $description,
                'created_by' => $actorId,
            ]);

            $this->audit->record('payable_created', SupplierPayable::class, $payable->id, $actorId, $idempotencyKey, [
                'amount' => $amount, 'currency' => $currency, 'supplier_id' => $supplierId,
            ]);

            return $payable;
        }, 3);
    }

    public function settle(
        int $payableId,
        string $amount,
        int $payableAccountId,
        int $cashAccountId,
        string $idempotencyKey,
        ?int $actorId = null,
        ?string $notes = null
    ): SupplierPayablePayment {
        $amount = $this->positive($amount);

        return DB::transaction(function () use (
            $payableId, $amount, $payableAccountId, $cashAccountId,
            $idempotencyKey, $actorId, $notes
        ) {
            $existing = SupplierPayablePayment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $payable = SupplierPayable::query()->lockForUpdate()->findOrFail($payableId);

            if (!in_array($payable->status, ['unpaid', 'partial'], true)) {
                throw new InvalidArgumentException('Payable is not payable.');
            }

            if (bccomp($amount, bcsub($payable->gross_amount, $payable->paid_amount, 4), 4) > 0) {
                throw new InvalidArgumentException('Settlement exceeds outstanding payable.');
            }

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Supplier payable settlement ' . $payable->reference,
                $payable->currency,
                [
                    ['account_id' => $payableAccountId, 'debit' => $amount, 'credit' => '0'],
                    ['account_id' => $cashAccountId, 'debit' => '0', 'credit' => $amount],
                ],
                'supplier-settlement:' . $idempotencyKey,
                $actorId,
                ['payable_id' => $payable->id]
            );

            $payment = SupplierPayablePayment::create([
                'supplier_payable_id' => $payable->id,
                'journal_entry_id' => $entry->id,
                'idempotency_key' => $idempotencyKey,
                'amount' => $amount,
                'currency' => $payable->currency,
                'paid_by' => $actorId,
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            $newPaid = bcadd($payable->paid_amount, $amount, 4);
            $payable->update([
                'paid_amount' => $newPaid,
                'status' => bccomp($newPaid, $payable->gross_amount, 4) === 0 ? 'paid' : 'partial',
            ]);

            $this->audit->record('payable_settled', SupplierPayable::class, $payable->id, $actorId, $idempotencyKey, [
                'amount' => $amount, 'total_paid' => $newPaid,
            ]);

            return $payment;
        }, 3);
    }

    private function positive(string $amount): string
    {
        if (!preg_match('/^\d+(\.\d{1,4})?$/', $amount) || bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Amount must be positive with at most four decimals.');
        }
        return bcadd($amount, '0', 4);
    }
}

<?php

namespace App\Services\Finance;

use App\Models\FinancialRefund;
use App\Models\PaymentTransaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinancialRefundService
{
    public function __construct(
        private LedgerPostingService $ledger,
        private FinancialPeriodService $periods,
        private FinancialAuditService $audit
    ) {}

    public function request(
        int $paymentId,
        string $amount,
        string $reason,
        string $idempotencyKey,
        ?int $walletId = null,
        ?int $actorId = null
    ): FinancialRefund {
        if (!preg_match('/^\d+(\.\d{1,4})?$/', $amount) || bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Invalid refund amount.');
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Refund reason is required.');
        }

        return DB::transaction(function () use ($paymentId, $amount, $reason, $idempotencyKey, $walletId, $actorId) {
            $existing = FinancialRefund::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $payment = PaymentTransaction::query()->lockForUpdate()->findOrFail($paymentId);

            if (!in_array($payment->status, ['approved', 'completed', 'paid'], true)) {
                throw new InvalidArgumentException('Only confirmed payments can be refunded.');
            }

            $alreadyRefunded = FinancialRefund::query()
                ->where('payment_transaction_id', $paymentId)
                ->whereIn('status', ['pending', 'approved'])
                ->sum('amount');

            if (bccomp(bcadd((string) $alreadyRefunded, $amount, 4), (string) $payment->amount, 4) > 0) {
                throw new InvalidArgumentException('Refund exceeds refundable payment balance.');
            }

            if ($walletId !== null) {
                $wallet = Wallet::query()->findOrFail($walletId);
                if ((int) $wallet->user_id !== (int) $payment->user_id || $wallet->currency !== $payment->currency) {
                    throw new InvalidArgumentException('Refund wallet does not belong to payment owner or currency.');
                }
            }

            $refund = FinancialRefund::create([
                'payment_transaction_id' => $payment->id,
                'wallet_id' => $walletId,
                'reference' => 'REF-' . strtoupper(bin2hex(random_bytes(8))),
                'idempotency_key' => $idempotencyKey,
                'amount' => bcadd($amount, '0', 4),
                'currency' => $payment->currency,
                'status' => 'pending',
                'reason' => $reason,
                'requested_by' => $actorId,
                'requested_at' => now(),
            ]);

            $this->audit->record('refund_requested', FinancialRefund::class, $refund->id, $actorId, $idempotencyKey, [
                'payment_id' => $payment->id, 'amount' => $amount, 'wallet_id' => $walletId,
            ]);

            return $refund;
        }, 3);
    }

    /**
     * Account IDs must be configured by the accounting administrator:
     * refund liability/clearing account and wallet available liability account.
     * This method does not claim that an external card/bank refund has settled.
     */
    public function approveToWallet(
        int $refundId,
        int $reviewerId,
        int $refundClearingAccountId,
        string $idempotencyKey
    ): FinancialRefund {
        return DB::transaction(function () use ($refundId, $reviewerId, $refundClearingAccountId, $idempotencyKey) {
            $refund = FinancialRefund::query()->lockForUpdate()->findOrFail($refundId);

            if ($refund->status !== 'pending') {
                throw new InvalidArgumentException('Refund is not pending.');
            }
            if (!$refund->wallet_id) {
                throw new InvalidArgumentException('This refund is not configured for wallet credit.');
            }

            $this->periods->assertPostingAllowed();

            $wallet = Wallet::query()->lockForUpdate()->findOrFail($refund->wallet_id);
            if ($wallet->status !== 'active' || $wallet->currency !== $refund->currency) {
                throw new InvalidArgumentException('Wallet is unavailable or currency mismatches.');
            }

            $entry = $this->ledger->post(
                'Refund credited to wallet ' . $refund->reference,
                $refund->currency,
                [
                    ['account_id' => $refundClearingAccountId, 'debit' => $refund->amount, 'credit' => '0'],
                    ['account_id' => $wallet->available_account_id, 'debit' => '0', 'credit' => $refund->amount],
                ],
                'refund-wallet:' . $idempotencyKey,
                $reviewerId,
                ['refund_id' => $refund->id, 'payment_id' => $refund->payment_transaction_id]
            );

            $refund->update([
                'journal_entry_id' => $entry->id,
                'status' => 'approved',
                'approved_by' => $reviewerId,
                'approved_at' => now(),
                'review_notes' => 'Credited to wallet ledger.',
            ]);

            $this->audit->record('refund_approved_wallet', FinancialRefund::class, $refund->id, $reviewerId, $idempotencyKey, [
                'amount' => $refund->amount, 'journal_entry_id' => $entry->id,
            ]);

            return $refund->refresh();
        }, 3);
    }

    public function reject(int $refundId, int $reviewerId, string $reason): FinancialRefund
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Rejection reason is required.');
        }

        return DB::transaction(function () use ($refundId, $reviewerId, $reason) {
            $refund = FinancialRefund::query()->lockForUpdate()->findOrFail($refundId);

            if ($refund->status !== 'pending') {
                throw new InvalidArgumentException('Only pending refunds can be rejected.');
            }

            $refund->update([
                'status' => 'rejected',
                'approved_by' => $reviewerId,
                'review_notes' => $reason,
            ]);

            $this->audit->record('refund_rejected', FinancialRefund::class, $refund->id, $reviewerId, null, [
                'reason' => $reason,
            ]);

            return $refund->refresh();
        }, 3);
    }
}

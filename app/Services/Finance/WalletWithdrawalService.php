<?php

namespace App\Services\Finance;

use App\Models\FinancialWithdrawalRequest;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletWithdrawalService
{
    public function __construct(
        private WalletService $wallets,
        private FinancialAuditService $audit,
        private FinancialPeriodService $periods,
        private LedgerPostingService $ledger
    ) {}

    public function request(
        int $walletId,
        int $userId,
        string $amount,
        string $destinationType,
        string $destinationReference,
        string $idempotencyKey
    ): FinancialWithdrawalRequest {
        if (!preg_match('/^\d+(\.\d{1,4})?$/', $amount) ||
            bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Invalid withdrawal amount.');
        }

        if (!in_array($destinationType, ['bank_account', 'cash_collection'], true) ||
            trim($destinationReference) === '' ||
            trim($idempotencyKey) === '') {
            throw new InvalidArgumentException('Invalid withdrawal destination.');
        }

        return DB::transaction(function () use (
            $walletId, $userId, $amount, $destinationType,
            $destinationReference, $idempotencyKey
        ) {
            $existing = FinancialWithdrawalRequest::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);

            if ((int) $wallet->user_id !== $userId || $wallet->status !== 'active') {
                throw new InvalidArgumentException('Wallet ownership or status validation failed.');
            }

            if ($wallet->single_transaction_limit !== null &&
                bccomp($amount, $wallet->single_transaction_limit, 4) > 0) {
                throw new InvalidArgumentException('Single withdrawal limit exceeded.');
            }

            $balance = $this->wallets->balance($wallet->id);

            if (bccomp($amount, $balance['available'], 4) > 0) {
                throw new InvalidArgumentException('Insufficient available balance.');
            }

            $this->periods->assertPostingAllowed();

            $this->wallets->reserve(
                $wallet->id,
                $amount,
                'withdrawal-reserve:' . $idempotencyKey,
                FinancialWithdrawalRequest::class,
                $idempotencyKey
            );

            $request = FinancialWithdrawalRequest::create([
                'wallet_id' => $wallet->id,
                'reference' => 'WDR-' . strtoupper(bin2hex(random_bytes(8))),
                'idempotency_key' => $idempotencyKey,
                'amount' => bcadd($amount, '0', 4),
                'currency' => $wallet->currency,
                'destination_type' => $destinationType,
                'destination_reference' => $destinationReference,
                'status' => 'pending',
                'requested_by' => $userId,
                'requested_at' => now(),
            ]);

            $this->audit->record(
                'withdrawal_requested',
                FinancialWithdrawalRequest::class,
                $request->id,
                $userId,
                $idempotencyKey,
                ['amount' => $amount, 'currency' => $wallet->currency]
            );

            return $request;
        }, 3);
    }

    public function reject(
        int $requestId,
        int $reviewerId,
        string $reason
    ): FinancialWithdrawalRequest {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Rejection reason is required.');
        }

        return DB::transaction(function () use ($requestId, $reviewerId, $reason) {
            $request = FinancialWithdrawalRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            if ($request->status !== 'pending') {
                throw new InvalidArgumentException('Withdrawal is not pending.');
            }

            $this->wallets->release(
                $request->wallet_id,
                $request->amount,
                'withdrawal-release:' . $request->idempotency_key,
                FinancialWithdrawalRequest::class,
                (string) $request->id
            );

            $request->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $reason,
            ]);

            $this->audit->record(
                'withdrawal_rejected',
                FinancialWithdrawalRequest::class,
                $request->id,
                $reviewerId,
                null,
                ['reason' => $reason]
            );

            return $request->refresh();
        }, 3);
    }

    /**
     * Mark the request paid only after an external bank/cash payout is confirmed.
     * Reserved liability is debited and the payout clearing account is credited.
     */
    public function confirmPaid(
        int $requestId,
        int $reviewerId,
        int $payoutClearingAccountId,
        string $externalPayoutReference
    ): FinancialWithdrawalRequest {
        if (trim($externalPayoutReference) === '') {
            throw new InvalidArgumentException('Payout confirmation reference is required.');
        }

        return DB::transaction(function () use (
            $requestId,
            $reviewerId,
            $payoutClearingAccountId,
            $externalPayoutReference
        ) {
            $request = FinancialWithdrawalRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            if ($request->status !== 'pending') {
                throw new InvalidArgumentException('Withdrawal is not pending.');
            }

            $wallet = Wallet::query()->lockForUpdate()->findOrFail($request->wallet_id);

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Confirmed wallet withdrawal ' . $request->reference,
                $request->currency,
                [
                    [
                        'account_id' => $wallet->reserved_account_id,
                        'debit' => $request->amount,
                        'credit' => '0',
                    ],
                    [
                        'account_id' => $payoutClearingAccountId,
                        'debit' => '0',
                        'credit' => $request->amount,
                    ],
                ],
                'withdrawal-paid:' . $request->id,
                $reviewerId,
                [
                    'withdrawal_id' => $request->id,
                    'external_payout_reference' => $externalPayoutReference,
                ]
            );

            $request->update([
                'status' => 'paid',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'journal_entry_id' => $entry->id,
                'review_notes' => 'External payout confirmed: ' . $externalPayoutReference,
            ]);

            $this->audit->record(
                'withdrawal_paid',
                FinancialWithdrawalRequest::class,
                $request->id,
                $reviewerId,
                'withdrawal-paid:' . $request->id,
                [
                    'journal_entry_id' => $entry->id,
                    'external_reference' => $externalPayoutReference,
                ]
            );

            return $request->refresh();
        }, 3);
    }
}

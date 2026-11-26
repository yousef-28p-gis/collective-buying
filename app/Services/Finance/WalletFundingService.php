<?php

namespace App\Services\Finance;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletFundingService
{
    public function __construct(
        private LedgerPostingService $ledger,
        private FinancialPeriodService $periods,
        private FinancialAuditService $audit
    ) {}

    public function creditVerifiedFunds(
        int $walletId,
        string $amount,
        int $clearingAccountId,
        string $externalReference,
        string $idempotencyKey,
        ?int $actorId = null
    ): WalletTransaction {
        $amount = $this->money($amount);

        if (trim($externalReference) === '' || trim($idempotencyKey) === '') {
            throw new InvalidArgumentException('External reference and idempotency key are required.');
        }

        return DB::transaction(function () use (
            $walletId,
            $amount,
            $clearingAccountId,
            $externalReference,
            $idempotencyKey,
            $actorId
        ) {
            $existing = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;

            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);

            if ($wallet->status !== 'active') {
                throw new InvalidArgumentException('Wallet is not active.');
            }

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Verified wallet funding',
                $wallet->currency,
                [
                    [
                        'account_id' => $clearingAccountId,
                        'debit' => $amount,
                        'credit' => '0',
                    ],
                    [
                        'account_id' => $wallet->available_account_id,
                        'debit' => '0',
                        'credit' => $amount,
                    ],
                ],
                'wallet-funding:' . $idempotencyKey,
                $actorId,
                [
                    'wallet_id' => $wallet->id,
                    'external_reference' => $externalReference,
                ]
            );

            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'journal_entry_id' => $entry->id,
                'idempotency_key' => $idempotencyKey,
                'transaction_type' => 'deposit',
                'amount' => $amount,
                'currency' => $wallet->currency,
                'status' => 'completed',
                'reference_type' => 'external_payment',
                'reference_id' => $externalReference,
            ]);

            $wallet->forceFill(['last_activity_at' => now()])->save();

            $this->audit->record(
                'wallet_funded',
                Wallet::class,
                $wallet->id,
                $actorId,
                $idempotencyKey,
                [
                    'amount' => $amount,
                    'currency' => $wallet->currency,
                    'journal_entry_id' => $entry->id,
                ]
            );

            return $transaction;
        }, 3);
    }

    private function money(string $amount): string
    {
        if (!preg_match('/^\d+(\.\d{1,4})?$/', $amount) ||
            bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Invalid positive monetary amount.');
        }

        return bcadd($amount, '0', 4);
    }
}

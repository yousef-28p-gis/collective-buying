<?php

namespace App\Services\Finance;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class WalletService
{
    public function __construct(
        private ChartOfAccountsService $accounts,
        private LedgerPostingService $ledger
    ) {
    }

    public function create(int $userId, string $currency = 'ILS'): Wallet
    {
        $currency = strtoupper(trim($currency));

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Invalid wallet currency.');
        }

        return DB::transaction(function () use ($userId, $currency) {
            $existing = Wallet::query()
                ->where('user_id', $userId)
                ->where('currency', $currency)
                ->first();

            if ($existing) {
                return $existing;
            }

            $suffix = $userId . '-' . $currency;

            $available = $this->accounts->ensureSystemAccount(
                'WALLET-AVAILABLE-' . $suffix,
                'Member wallet available balance ' . $suffix,
                'liability',
                $currency
            );

            $reserved = $this->accounts->ensureSystemAccount(
                'WALLET-RESERVED-' . $suffix,
                'Member wallet reserved balance ' . $suffix,
                'liability',
                $currency
            );

            return Wallet::create([
                'user_id' => $userId,
                'currency' => $currency,
                'available_account_id' => $available->id,
                'reserved_account_id' => $reserved->id,
                'status' => 'active',
            ]);
        }, 3);
    }

    public function balance(int $walletId): array
    {
        $wallet = Wallet::with(['availableAccount', 'reservedAccount'])
            ->findOrFail($walletId);

        return [
            'wallet_id' => $wallet->id,
            'currency' => $wallet->currency,
            'available' => $this->accountBalance($wallet->available_account_id),
            'reserved' => $this->accountBalance($wallet->reserved_account_id),
        ];
    }

    public function reserve(
        int $walletId,
        string $amount,
        string $idempotencyKey,
        string $referenceType,
        string $referenceId
    ): WalletTransaction {
        return $this->transfer(
            $walletId,
            $amount,
            $idempotencyKey,
            'reserve',
            'available_account_id',
            'reserved_account_id',
            $referenceType,
            $referenceId
        );
    }

    public function release(
        int $walletId,
        string $amount,
        string $idempotencyKey,
        string $referenceType,
        string $referenceId
    ): WalletTransaction {
        return $this->transfer(
            $walletId,
            $amount,
            $idempotencyKey,
            'release',
            'reserved_account_id',
            'available_account_id',
            $referenceType,
            $referenceId
        );
    }

    private function transfer(
        int $walletId,
        string $amount,
        string $key,
        string $type,
        string $fromField,
        string $toField,
        string $referenceType,
        string $referenceId
    ): WalletTransaction {
        if (!is_numeric($amount) || bccomp((string) $amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Amount must be positive.');
        }

        if (trim($key) === '') {
            throw new InvalidArgumentException('Idempotency key is required.');
        }

        return DB::transaction(function () use (
            $walletId, $amount, $key, $type,
            $fromField, $toField, $referenceType, $referenceId
        ) {
            $existing = WalletTransaction::where('idempotency_key', $key)->first();

            if ($existing) {
                return $existing;
            }

            $wallet = Wallet::query()
                ->lockForUpdate()
                ->findOrFail($walletId);

            if ($wallet->status !== 'active') {
                throw new InvalidArgumentException('Wallet is not active.');
            }

            $amount = bcadd((string) $amount, '0', 4);

            if (bccomp(
                $amount,
                $this->accountBalance($wallet->{$fromField}),
                4
            ) > 0) {
                throw new InvalidArgumentException('Insufficient wallet balance.');
            }

            $entry = $this->ledger->post(
                ucfirst($type) . ' wallet balance',
                $wallet->currency,
                [
                    [
                        'account_id' => $wallet->{$fromField},
                        'debit' => $amount,
                        'credit' => '0',
                    ],
                    [
                        'account_id' => $wallet->{$toField},
                        'debit' => '0',
                        'credit' => $amount,
                    ],
                ],
                'wallet:' . $wallet->id . ':' . $key
            );

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'journal_entry_id' => $entry->id,
                'idempotency_key' => $key,
                'transaction_type' => $type,
                'amount' => $amount,
                'currency' => $wallet->currency,
                'status' => 'completed',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        }, 3);
    }

    private function accountBalance(int $accountId): string
    {
        $account = DB::table('ledger_accounts')
            ->where('id', $accountId)
            ->first();

        if (!$account) {
            throw new RuntimeException('Wallet ledger account is missing.');
        }

        $totals = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.ledger_account_id', $accountId)
            ->where('entries.status', 'posted')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) AS debits')
            ->selectRaw('COALESCE(SUM(lines.credit), 0) AS credits')
            ->first();

        if ($account->normal_balance === 'credit') {
            return bcsub((string) $totals->credits, (string) $totals->debits, 4);
        }

        return bcsub((string) $totals->debits, (string) $totals->credits, 4);
    }
}

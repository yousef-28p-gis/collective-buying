<?php

namespace App\Services\Finance;

use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LedgerPostingService
{
    public function post(
        string $description,
        string $currency,
        array $lines,
        string $idempotencyKey,
        ?int $actorId = null,
        array $metadata = [],
        ?int $reversalOfId = null
    ): JournalEntry {
        $currency = strtoupper(trim($currency));

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Invalid currency.');
        }

        if (trim($description) === '' || trim($idempotencyKey) === '') {
            throw new InvalidArgumentException('Description and idempotency key are required.');
        }

        if (count($lines) < 2) {
            throw new InvalidArgumentException('A journal entry requires at least two lines.');
        }

        // Every journal posting must respect closed financial periods.
        app(\App\Services\Finance\FinancialPeriodService::class)
            ->assertPostingAllowed();

        return DB::transaction(function () use (
            $description,
            $currency,
            $lines,
            $idempotencyKey,
            $actorId,
            $metadata,
            $reversalOfId
        ) {
            $existing = JournalEntry::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing->load('lines');
            }

            $normalized = [];
            $accountIds = [];
            $totalDebit = '0.0000';
            $totalCredit = '0.0000';

            foreach ($lines as $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                $debit = $this->decimal($line['debit'] ?? '0');
                $credit = $this->decimal($line['credit'] ?? '0');

                if ($accountId < 1) {
                    throw new InvalidArgumentException('Invalid ledger account.');
                }

                if (
                    bccomp($debit, '0', 4) < 0
                    || bccomp($credit, '0', 4) < 0
                    || (bccomp($debit, '0', 4) > 0 && bccomp($credit, '0', 4) > 0)
                    || (bccomp($debit, '0', 4) === 0 && bccomp($credit, '0', 4) === 0)
                ) {
                    throw new InvalidArgumentException('Each line must contain either debit or credit.');
                }

                $normalized[] = [
                    'account_id' => $accountId,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $line['description'] ?? null,
                    'metadata' => $line['metadata'] ?? null,
                ];
                $accountIds[] = $accountId;
                $totalDebit = bcadd($totalDebit, $debit, 4);
                $totalCredit = bcadd($totalCredit, $credit, 4);
            }

            if (bccomp($totalDebit, $totalCredit, 4) !== 0) {
                throw new InvalidArgumentException('Journal entry is not balanced.');
            }

            $accounts = LedgerAccount::query()
                ->whereIn('id', array_unique($accountIds))
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($normalized as $line) {
                $account = $accounts->get($line['account_id']);

                if (!$account) {
                    throw new InvalidArgumentException('Ledger account not found or inactive.');
                }

                if (
                    $account->currency !== null
                    && strtoupper($account->currency) !== $currency
                ) {
                    throw new InvalidArgumentException('Journal currency does not match account currency.');
                }
            }

            $entry = JournalEntry::create([
                'entry_number' => 'JE-' . strtoupper(Str::random(20)),
                'idempotency_key' => $idempotencyKey,
                'description' => $description,
                'currency' => $currency,
                'status' => 'posted',
                'posted_at' => now(),
                'created_by' => $actorId,
                'reversal_of_id' => $reversalOfId,
                'metadata' => $metadata,
            ]);

            foreach ($normalized as $line) {
                $entry->lines()->create([
                    'ledger_account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'currency' => $currency,
                    'description' => $line['description'],
                    'metadata' => $line['metadata'],
                ]);
            }

            return $entry->load('lines');
        }, 3);
    }

    public function reverse(
        int $entryId,
        string $reason,
        string $idempotencyKey,
        ?int $actorId = null
    ): JournalEntry {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Reversal reason is required.');
        }

        return DB::transaction(function () use (
            $entryId,
            $reason,
            $idempotencyKey,
            $actorId
        ) {
            $entry = JournalEntry::query()
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($entryId);

            $existing = JournalEntry::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing->load('lines');
            }

            if ($entry->status !== 'posted') {
                throw new InvalidArgumentException('Only posted entries can be reversed.');
            }

            if (JournalEntry::where('reversal_of_id', $entry->id)->exists()) {
                throw new InvalidArgumentException('Entry has already been reversed.');
            }

            $lines = [];

            foreach ($entry->lines as $line) {
                $lines[] = [
                    'account_id' => $line->ledger_account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => 'Reversal: ' . $reason,
                ];
            }

            return $this->post(
                'Reversal of ' . $entry->entry_number . ': ' . $reason,
                $entry->currency,
                $lines,
                $idempotencyKey,
                $actorId,
                ['reversal_of' => $entry->id, 'reason' => $reason],
                $entry->id
            );
        }, 3);
    }

    private function decimal(mixed $value): string
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Invalid monetary amount.');
        }

        $value = (string) $value;

        if (str_contains($value, 'e') || str_contains($value, 'E')) {
            throw new InvalidArgumentException('Scientific notation is not accepted for money.');
        }

        if (!preg_match('/^\d+(\.\d{1,4})?$/', $value)) {
            throw new InvalidArgumentException('Money must have at most four decimal places.');
        }

        return bcadd($value, '0', 4);
    }
}

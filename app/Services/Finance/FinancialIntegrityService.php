<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class FinancialIntegrityService
{
    public function run(): array
    {
        return $this->inspect();
    }

    public function inspect(): array
    {
        $checks = [];

        $checks['wallets_table'] = $this->tableCheck('wallets');
        $checks['wallet_transactions_table'] =
            $this->tableCheck('wallet_transactions');
        $checks['journal_entries_table'] =
            $this->tableCheck('journal_entries');
        $checks['journal_entry_lines_table'] =
            $this->tableCheck('journal_entry_lines');

        $checks['negative_wallet_balances'] =
            $this->negativeWalletBalances();

        $checks['unbalanced_journal_entries'] =
            $this->unbalancedJournalEntries();

        $checks['supplier_payables'] =
            $this->optionalCount('supplier_payables');

        $checks['platform_commissions'] =
            $this->optionalCount('platform_commissions');

        $checks['financial_refunds'] =
            $this->optionalCount('financial_refunds');

        $checks['financial_withdrawal_requests'] =
            $this->optionalCount('financial_withdrawal_requests');

        $failures = [];

        foreach ($checks as $key => $result) {
            if (($result['status'] ?? null) === 'failed') {
                $failures[$key] = $result;
            }
        }

        return [
            'status' => count($failures) === 0 ? 'healthy' : 'degraded',
            'healthy' => count($failures) === 0,
            'checked_at' => now()->toISOString(),
            'checks' => $checks,
            'failures' => $failures,
        ];
    }

    private function tableCheck(string $table): array
    {
        return [
            'status' => Schema::hasTable($table) ? 'ok' : 'skipped',
            'exists' => Schema::hasTable($table),
        ];
    }

    private function optionalCount(string $table): array
    {
        if (!Schema::hasTable($table)) {
            return [
                'status' => 'skipped',
                'reason' => 'Table not installed yet.',
                'count' => null,
            ];
        }

        try {
            return [
                'status' => 'ok',
                'count' => DB::table($table)->count(),
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'status' => 'failed',
                'reason' => 'Unable to inspect table.',
            ];
        }
    }

    private function negativeWalletBalances(): array
    {
        if (
            !Schema::hasTable('wallets')
            || !Schema::hasColumn('wallets', 'balance')
        ) {
            return [
                'status' => 'skipped',
                'reason' => 'Wallet balance column unavailable.',
                'count' => null,
            ];
        }

        try {
            $count = DB::table('wallets')
                ->where('balance', '<', 0)
                ->count();

            return [
                'status' => $count === 0 ? 'ok' : 'failed',
                'count' => $count,
            ];
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'failed', 'reason' => 'Wallet check failed.'];
        }
    }

    private function unbalancedJournalEntries(): array
    {
        if (
            !Schema::hasTable('journal_entries')
            || !Schema::hasTable('journal_entry_lines')
            || !Schema::hasColumn('journal_entry_lines', 'debit')
            || !Schema::hasColumn('journal_entry_lines', 'credit')
            || !Schema::hasColumn('journal_entry_lines', 'journal_entry_id')
        ) {
            return [
                'status' => 'skipped',
                'reason' => 'Ledger schema incomplete.',
                'count' => null,
            ];
        }

        try {
            // Aggregate inside a subquery. Do not call count() on a
            // grouped SELECT * query; PostgreSQL rejects that pattern.
            $imbalanced = DB::table('journal_entry_lines')
                ->select('journal_entry_id')
                ->selectRaw('SUM(debit) AS total_debit')
                ->selectRaw('SUM(credit) AS total_credit')
                ->groupBy('journal_entry_id')
                ->havingRaw('SUM(debit) <> SUM(credit)');

            $count = DB::query()
                ->fromSub($imbalanced, 'imbalanced_entries')
                ->count();

            return [
                'status' => $count === 0 ? 'ok' : 'failed',
                'count' => $count,
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'status' => 'failed',
                'reason' => 'Ledger integrity query failed.',
            ];
        }
    }
}

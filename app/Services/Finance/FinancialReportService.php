<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    public function trialBalance(string $currency = 'ILS'): array
    {
        return DB::table('ledger_accounts as a')
            ->leftJoin('journal_entry_lines as l', 'l.ledger_account_id', '=', 'a.id')
            ->leftJoin('journal_entries as e', function ($join) {
                $join->on('e.id', '=', 'l.journal_entry_id')->where('e.status', '=', 'posted');
            })
            ->where(function ($q) use ($currency) {
                $q->whereNull('l.currency')->orWhere('l.currency', strtoupper($currency));
            })
            ->groupBy('a.id', 'a.account_code', 'a.name', 'a.account_type', 'a.normal_balance')
            ->select(
                'a.id',
                'a.account_code',
                'a.name',
                'a.account_type',
                'a.normal_balance'
            )
            ->selectRaw('COALESCE(SUM(l.debit), 0) AS total_debit')
            ->selectRaw('COALESCE(SUM(l.credit), 0) AS total_credit')
            ->orderBy('a.account_code')
            ->get()
            ->map(function ($row) {
                $row->balance = $row->normal_balance === 'credit'
                    ? bcsub((string) $row->total_credit, (string) $row->total_debit, 4)
                    : bcsub((string) $row->total_debit, (string) $row->total_credit, 4);
                return $row;
            })->all();
    }

    public function payablesSummary(): array
    {
        return [
            'count' => DB::table('supplier_payables')->count(),
            'gross' => DB::table('supplier_payables')->sum('gross_amount'),
            'paid' => DB::table('supplier_payables')->sum('paid_amount'),
            'outstanding' => DB::table('supplier_payables')
                ->selectRaw('COALESCE(SUM(gross_amount - paid_amount), 0) AS amount')
                ->value('amount'),
        ];
    }

    public function commissionsSummary(): array
    {
        return [
            'count' => DB::table('platform_commissions')->count(),
            'accrued' => DB::table('platform_commissions')->where('status', 'accrued')->sum('commission_amount'),
            'currency_breakdown' => DB::table('platform_commissions')
                ->select('currency')
                ->selectRaw('SUM(commission_amount) AS total')
                ->groupBy('currency')
                ->get()
                ->toArray(),
        ];
    }

    public function refundsSummary(): array
    {
        return DB::table('financial_refunds')
            ->select('status')
            ->selectRaw('COUNT(*) AS count')
            ->selectRaw('SUM(amount) AS amount')
            ->groupBy('status')
            ->get()
            ->toArray();
    }
}

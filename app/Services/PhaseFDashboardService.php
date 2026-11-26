<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PhaseFDashboardService
{
    public function general(): array
    {
        return [
            'members' => DB::table('users')->count(),
            'suppliers' => DB::table('supplier_profiles')->count(),
            'products' => DB::table('collective_products')->count(),
            'groups' => DB::table('buying_groups')->count(),
            'orders' => DB::table('collective_orders')->count(),
            'pending_orders' => DB::table('collective_orders')
                ->where('status', 'pending_payment')->count(),
            'open_disputes' => $this->countIfExists(
                'order_disputes',
                fn ($q) => $q->whereNotIn('status', ['resolved', 'closed'])
            ),
            'pending_documents' => $this->countIfExists(
                'member_documents',
                fn ($q) => $q->whereIn('status', ['pending', 'submitted'])
            ),
        ];
    }

    public function accounting(): array
    {
        return [
            'payables' => $this->sumTable(
                'supplier_payables',
                'gross_amount'
            ),
            'paid_payables' => $this->sumTable(
                'supplier_payables',
                'paid_amount'
            ),
            'commissions' => $this->sumTable(
                'platform_commissions',
                'commission_amount'
            ),
            'pending_refunds' => $this->countIfExists(
                'financial_refunds',
                fn ($q) => $q->where('status', 'pending')
            ),
            'pending_withdrawals' => $this->countIfExists(
                'financial_withdrawal_requests',
                fn ($q) => $q->where('status', 'pending')
            ),
            'unsettled_invoices' => $this->countIfExists(
                'supplier_invoices',
                fn ($q) => $q->whereIn('status', [
                    'approved',
                    'partially_paid',
                ])
            ),
        ];
    }

    public function compliance(): array
    {
        return [
            'audit_events' => DB::table('audit_logs')->count(),
            'pending_documents' => $this->countIfExists(
                'member_documents',
                fn ($q) => $q->whereIn('status', ['pending', 'submitted'])
            ),
            'open_disputes' => $this->countIfExists(
                'order_disputes',
                fn ($q) => $q->whereNotIn('status', ['resolved', 'closed'])
            ),
            'pending_reconciliations' => $this->countIfExists(
                'financial_reconciliations',
                fn ($q) => $q->whereIn('status', ['pending', 'unmatched'])
            ),
        ];
    }

    public function supplier(int $userId): array
    {
        $supplier = DB::table('supplier_profiles')
            ->where('user_id', $userId)
            ->first();

        if (!$supplier) {
            throw ValidationException::withMessages([
                'supplier' => 'لا يوجد ملف مورد مرتبط بهذا الحساب.',
            ]);
        }

        $supplierId = $supplier->id;

        return [
            'supplier' => $supplier,
            'products' => DB::table('collective_products')
                ->where('supplier_id', $supplierId)->count(),
            'orders' => DB::table('collective_orders')
                ->where('supplier_id', $supplierId)->count(),
            'payables' => DB::table('supplier_payables')
                ->where('supplier_id', $supplierId)
                ->get(),
            'commissions' => DB::table('platform_commissions')
                ->where('supplier_id', $supplierId)
                ->get(),
            'invoices' => $this->rowsIfExists(
                'supplier_invoices',
                fn ($q) => $q->where('supplier_id', $supplierId)
            ),
        ];
    }

    public function member(int $userId): array
    {
        return [
            'orders' => DB::table('collective_orders')
                ->where('user_id', $userId)
                ->orderByDesc('created_at')
                ->limit(100)
                ->get(),

            'groups' => DB::table('buying_group_members')
                ->where('user_id', $userId)
                ->orderByDesc('created_at')
                ->limit(100)
                ->get(),

            'wallets' => DB::table('wallets')
                ->where('user_id', $userId)
                ->get(),

            'documents' => $this->rowsIfExists(
                'member_documents',
                fn ($q) => $q->where('user_id', $userId)
            ),
        ];
    }

    public function operationalReport(
        string $from,
        string $until
    ): array {
        $this->validatePeriod($from, $until);

        return [
            'period' => compact('from', 'until'),

            'orders' => DB::table('collective_orders')
                ->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->get(),

            'groups' => DB::table('buying_groups')
                ->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->count(),

            'new_members' => DB::table('users')
                ->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->count(),
        ];
    }

    public function financialReport(
        string $from,
        string $until,
        string $currency = 'ILS'
    ): array {
        $this->validatePeriod($from, $until);

        $currency = strtoupper($currency);

        return [
            'period' => compact('from', 'until'),

            'currency' => $currency,

            'payables' => DB::table('supplier_payables')
                ->where('currency', $currency)
                ->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->selectRaw('
                    COUNT(*) as count,
                    COALESCE(SUM(gross_amount),0) as gross,
                    COALESCE(SUM(paid_amount),0) as paid
                ')
                ->first(),

            'commissions' => DB::table('platform_commissions')
                ->where('currency', $currency)
                ->whereBetween('recognized_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->selectRaw('
                    COUNT(*) as count,
                    COALESCE(SUM(commission_amount),0) as total
                ')
                ->first(),

            'refunds' => $this->rowsIfExists(
                'financial_refunds',
                fn ($q) => $q
                    ->where('currency', $currency)
                    ->whereBetween('created_at', [
                        $from . ' 00:00:00',
                        $until . ' 23:59:59',
                    ])
            ),
        ];
    }

    private function validatePeriod(string $from, string $until): void
    {
        if ($from > $until) {
            throw ValidationException::withMessages([
                'period' => 'الفترة الزمنية غير صحيحة.',
            ]);
        }
    }

    private function countIfExists(string $table, ?callable $filter = null): int
    {
        if (!DB::getSchemaBuilder()->hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if ($filter) {
            $filter($query);
        }

        return $query->count();
    }

    private function sumTable(string $table, string $column): float
    {
        if (!DB::getSchemaBuilder()->hasTable($table)) {
            return 0;
        }

        return (float) DB::table($table)->sum($column);
    }

    private function rowsIfExists(string $table, ?callable $filter = null)
    {
        if (!DB::getSchemaBuilder()->hasTable($table)) {
            return collect();
        }

        $query = DB::table($table);

        if ($filter) {
            $filter($query);
        }

        return $query->orderByDesc('id')->limit(100)->get();
    }
}

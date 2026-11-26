<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinancialLimitService
{
    public function set(
        string $scope,
        string $scopeKey,
        string $limitType,
        string $amount,
        string $currency = 'ILS',
        array $metadata = []
    ): object {
        if (!in_array($scope, ['global', 'user', 'wallet', 'supplier'], true)) {
            throw new InvalidArgumentException('Invalid financial limit scope.');
        }

        if (!preg_match('/^\d+(\.\d{1,4})?$/', $amount) ||
            bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Invalid limit amount.');
        }

        $key = [
            'scope' => $scope,
            'scope_key' => $scopeKey,
            'limit_type' => $limitType,
            'currency' => strtoupper($currency),
        ];

        DB::table('financial_limits')->updateOrInsert($key, [
            'limit_amount' => $amount,
            'is_active' => true,
            'metadata' => json_encode($metadata),
            'updated_at' => now(),
            'created_at' => now(),
        ]);

        return DB::table('financial_limits')->where($key)->first();
    }

    public function assertWithinLimit(
        string $scope,
        string $scopeKey,
        string $limitType,
        string $amount,
        string $currency
    ): void {
        $limit = DB::table('financial_limits')
            ->where('scope', $scope)
            ->where('scope_key', $scopeKey)
            ->where('limit_type', $limitType)
            ->where('currency', strtoupper($currency))
            ->where('is_active', true)
            ->first();

        if (!$limit) {
            $limit = DB::table('financial_limits')
                ->where('scope', 'global')
                ->where('scope_key', '*')
                ->where('limit_type', $limitType)
                ->where('currency', strtoupper($currency))
                ->where('is_active', true)
                ->first();
        }

        if ($limit && bccomp($amount, (string) $limit->limit_amount, 4) > 0) {
            throw new InvalidArgumentException('Financial operation limit exceeded.');
        }
    }

    public function recordDaily(
        string $counterKey,
        string $amount
    ): void {
        $date = now()->toDateString();

        DB::transaction(function () use ($counterKey, $amount, $date) {
            DB::table('financial_daily_counters')->insertOrIgnore([
                'counter_key' => $counterKey,
                'counter_date' => $date,
                'total_amount' => '0.0000',
                'operation_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('financial_daily_counters')
                ->where('counter_key', $counterKey)
                ->where('counter_date', $date)
                ->lockForUpdate()
                ->first();

            DB::table('financial_daily_counters')
                ->where('id', $counter->id)
                ->update([
                    'total_amount' => bcadd((string) $counter->total_amount, $amount, 4),
                    'operation_count' => $counter->operation_count + 1,
                    'updated_at' => now(),
                ]);
        }, 3);
    }
}

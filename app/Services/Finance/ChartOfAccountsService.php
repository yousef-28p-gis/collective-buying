<?php

namespace App\Services\Finance;

use App\Models\LedgerAccount;
use InvalidArgumentException;

class ChartOfAccountsService
{
    public function create(array $data): LedgerAccount
    {
        $type = $data['account_type'] ?? '';
        $normal = $data['normal_balance'] ?? '';

        if (!in_array($type, ['asset', 'liability', 'equity', 'revenue', 'expense'], true)) {
            throw new InvalidArgumentException('Invalid account type.');
        }

        $expected = in_array($type, ['asset', 'expense'], true)
            ? 'debit'
            : 'credit';

        if ($normal !== $expected) {
            throw new InvalidArgumentException('Invalid normal balance for account type.');
        }

        $code = strtoupper(trim((string) ($data['account_code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));

        if ($code === '' || $name === '') {
            throw new InvalidArgumentException('Account code and name are required.');
        }

        return LedgerAccount::create([
            'account_code' => $code,
            'name' => $name,
            'account_type' => $type,
            'normal_balance' => $normal,
            'currency' => isset($data['currency'])
                ? strtoupper($data['currency'])
                : null,
            'is_system' => (bool) ($data['is_system'] ?? false),
            'is_active' => true,
            'parent_id' => $data['parent_id'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    public function findByCode(string $code): LedgerAccount
    {
        return LedgerAccount::query()
            ->where('account_code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function ensureSystemAccount(
        string $code,
        string $name,
        string $type,
        string $currency
    ): LedgerAccount {
        $normal = in_array($type, ['asset', 'expense'], true)
            ? 'debit'
            : 'credit';

        return LedgerAccount::firstOrCreate(
            ['account_code' => strtoupper($code)],
            [
                'name' => $name,
                'account_type' => $type,
                'normal_balance' => $normal,
                'currency' => strtoupper($currency),
                'is_system' => true,
                'is_active' => true,
            ]
        );
    }
}

<?php

namespace Tests\Feature\Finance;

use App\Models\LedgerAccount;
use App\Models\JournalEntry;
use App\Services\Finance\ChartOfAccountsService;
use App\Services\Finance\LedgerPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class LedgerPostingTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $code, string $type): LedgerAccount
    {
        return app(ChartOfAccountsService::class)->create([
            'account_code' => $code,
            'name' => $code,
            'account_type' => $type,
            'normal_balance' => in_array($type, ['asset', 'expense'])
                ? 'debit'
                : 'credit',
            'currency' => 'ILS',
        ]);
    }

    public function test_balanced_entry_is_posted(): void
    {
        $cash = $this->account('TEST-CASH', 'asset');
        $capital = $this->account('TEST-CAPITAL', 'equity');

        $entry = app(LedgerPostingService::class)->post(
            'Initial capital',
            'ILS',
            [
                ['account_id' => $cash->id, 'debit' => '100.0000', 'credit' => '0'],
                ['account_id' => $capital->id, 'debit' => '0', 'credit' => '100.0000'],
            ],
            'test-balanced-entry'
        );

        $this->assertSame('posted', $entry->status);
        $this->assertCount(2, $entry->lines);
    }

    public function test_unbalanced_entry_is_rejected(): void
    {
        $cash = $this->account('TEST-CASH-2', 'asset');
        $capital = $this->account('TEST-CAPITAL-2', 'equity');

        $this->expectException(InvalidArgumentException::class);

        app(LedgerPostingService::class)->post(
            'Invalid entry',
            'ILS',
            [
                ['account_id' => $cash->id, 'debit' => '100', 'credit' => '0'],
                ['account_id' => $capital->id, 'debit' => '0', 'credit' => '90'],
            ],
            'test-unbalanced-entry'
        );
    }

    public function test_duplicate_idempotency_key_returns_existing_entry(): void
    {
        $cash = $this->account('TEST-CASH-3', 'asset');
        $capital = $this->account('TEST-CAPITAL-3', 'equity');

        $service = app(LedgerPostingService::class);

        $lines = [
            ['account_id' => $cash->id, 'debit' => '50', 'credit' => '0'],
            ['account_id' => $capital->id, 'debit' => '0', 'credit' => '50'],
        ];

        $first = $service->post('Test', 'ILS', $lines, 'same-key');
        $second = $service->post('Test', 'ILS', $lines, 'same-key');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, JournalEntry::where('idempotency_key', 'same-key')->count());
    }

    public function test_reversal_creates_opposite_entry(): void
    {
        $cash = $this->account('TEST-CASH-4', 'asset');
        $capital = $this->account('TEST-CAPITAL-4', 'equity');

        $service = app(LedgerPostingService::class);

        $entry = $service->post(
            'Original',
            'ILS',
            [
                ['account_id' => $cash->id, 'debit' => '75', 'credit' => '0'],
                ['account_id' => $capital->id, 'debit' => '0', 'credit' => '75'],
            ],
            'original-entry'
        );

        $reversal = $service->reverse(
            $entry->id,
            'Test reversal',
            'reversal-entry'
        );

        $this->assertSame($entry->id, $reversal->reversal_of_id);
        $this->assertSame('75.0000', $reversal->lines[0]->credit);
        $this->assertSame('75.0000', $reversal->lines[1]->debit);
    }
}

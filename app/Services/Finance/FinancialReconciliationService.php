<?php

namespace App\Services\Finance;

use App\Models\FinancialReconciliation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinancialReconciliationService
{
    public function import(
        string $source,
        string $externalReference,
        string $amount,
        string $currency,
        ?string $internalReference = null,
        array $metadata = []
    ): FinancialReconciliation {
        if (trim($source) === '' || trim($externalReference) === '' ||
            !preg_match('/^\d+(\.\d{1,4})?$/', $amount) ||
            !preg_match('/^[A-Z]{3}$/', strtoupper($currency))) {
            throw new InvalidArgumentException('Invalid reconciliation record.');
        }

        return FinancialReconciliation::firstOrCreate(
            ['source' => $source, 'external_reference' => $externalReference],
            [
                'internal_reference' => $internalReference,
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'status' => 'unmatched',
                'metadata' => $metadata,
            ]
        );
    }

    public function match(int $id, string $internalReference, int $reviewerId): FinancialReconciliation
    {
        return DB::transaction(function () use ($id, $internalReference, $reviewerId) {
            $record = FinancialReconciliation::query()->lockForUpdate()->findOrFail($id);

            if ($record->status === 'matched') {
                if ($record->internal_reference !== $internalReference) {
                    throw new InvalidArgumentException('Reconciliation record already matched differently.');
                }
                return $record;
            }

            $record->update([
                'internal_reference' => $internalReference,
                'status' => 'matched',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            app(FinancialAuditService::class)->record(
                'reconciliation_matched',
                FinancialReconciliation::class,
                $record->id,
                $reviewerId,
                null,
                ['internal_reference' => $internalReference]
            );

            return $record->refresh();
        }, 3);
    }
}

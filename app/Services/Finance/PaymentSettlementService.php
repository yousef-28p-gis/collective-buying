<?php

namespace App\Services\Finance;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentSettlementService
{
    public function __construct(
        private LedgerPostingService $ledger,
        private FinancialPeriodService $periods,
        private FinancialAuditService $audit
    ) {}

    /**
     * Call only after independently verifying the provider/bank evidence.
     * This method records accounting recognition; it does not contact a gateway.
     */
    public function settleVerified(
        int $paymentId,
        int $clearingAccountId,
        int $customerFundsLiabilityAccountId,
        string $verificationReference,
        int $actorId
    ): PaymentTransaction {
        if (trim($verificationReference) === '') {
            throw new InvalidArgumentException('Verification reference is required.');
        }

        return DB::transaction(function () use (
            $paymentId,
            $clearingAccountId,
            $customerFundsLiabilityAccountId,
            $verificationReference,
            $actorId
        ) {
            $payment = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            if ($payment->status !== 'approved') {
                throw new InvalidArgumentException('Payment must be approved before settlement.');
            }

            if ($payment->journal_entry_id) {
                return $payment;
            }

            $this->periods->assertPostingAllowed();

            $entry = $this->ledger->post(
                'Verified payment settlement ' . $payment->payment_number,
                $payment->currency,
                [
                    [
                        'account_id' => $clearingAccountId,
                        'debit' => $payment->amount,
                        'credit' => '0',
                    ],
                    [
                        'account_id' => $customerFundsLiabilityAccountId,
                        'debit' => '0',
                        'credit' => $payment->amount,
                    ],
                ],
                'payment-settlement:' . $payment->id,
                $actorId,
                [
                    'payment_id' => $payment->id,
                    'verification_reference' => $verificationReference,
                    'verification_method' => $payment->payment_method,
                ]
            );

            $payment->journal_entry_id = $entry->id;
            $payment->status = 'completed';

            $metadata = is_array($payment->metadata)
                ? $payment->metadata
                : [];

            $metadata['settlement'] = [
                'verification_reference' => $verificationReference,
                'journal_entry_id' => $entry->id,
                'verified_by' => $actorId,
                'verified_at' => now()->toISOString(),
            ];

            $payment->metadata = $metadata;
            $payment->save();

            $this->audit->record(
                'payment_settled',
                PaymentTransaction::class,
                $payment->id,
                $actorId,
                'payment-settlement:' . $payment->id,
                [
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'journal_entry_id' => $entry->id,
                ]
            );

            return $payment->refresh();
        }, 3);
    }
}

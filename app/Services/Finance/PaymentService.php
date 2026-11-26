<?php

namespace App\Services\Finance;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaymentService
{
    public function submit(array $data): PaymentTransaction
    {
        $amount = (string) ($data['amount'] ?? '');

        if (!is_numeric($amount) || bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('Invalid payment amount.');
        }

        $currency = strtoupper((string) ($data['currency'] ?? 'ILS'));

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Invalid currency.');
        }

        $method = $data['payment_method'] ?? '';

        if (!in_array($method, ['bank_transfer', 'cash', 'gateway', 'wallet'], true)) {
            throw new InvalidArgumentException('Unsupported payment method.');
        }

        return DB::transaction(function () use ($data, $amount, $currency, $method) {
            $existing = PaymentTransaction::where(
                'idempotency_key',
                $data['idempotency_key']
            )->first();

            if ($existing) {
                return $existing;
            }

            return PaymentTransaction::create([
                'user_id' => $data['user_id'],
                'wallet_id' => $data['wallet_id'] ?? null,
                'collective_order_id' => $data['collective_order_id'] ?? null,
                'payment_number' => 'PAY-' . strtoupper(Str::random(20)),
                'idempotency_key' => $data['idempotency_key'],
                'payment_method' => $method,
                'provider' => $data['provider'] ?? null,
                'provider_reference' => $data['provider_reference'] ?? null,
                'amount' => bcadd($amount, '0', 4),
                'currency' => $currency,
                'status' => 'pending',
                'submitted_at' => now(),
                'metadata' => $data['metadata'] ?? null,
            ]);
        }, 3);
    }

    public function approve(
        int $paymentId,
        int $reviewerId,
        string $notes
    ): PaymentTransaction {
        return DB::transaction(function () use ($paymentId, $reviewerId, $notes) {
            $payment = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            if ($payment->status !== 'pending') {
                throw new InvalidArgumentException('Payment is not awaiting review.');
            }

            $payment->update([
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'review_notes' => $notes,
                'confirmed_at' => now(),
            ]);

            return $payment->refresh();
        }, 3);
    }

    public function reject(
        int $paymentId,
        int $reviewerId,
        string $reason
    ): PaymentTransaction {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Rejection reason is required.');
        }

        return DB::transaction(function () use ($paymentId, $reviewerId, $reason) {
            $payment = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            if ($payment->status !== 'pending') {
                throw new InvalidArgumentException('Payment is not awaiting review.');
            }

            $payment->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewerId,
                'review_notes' => $reason,
            ]);

            return $payment->refresh();
        }, 3);
    }
}

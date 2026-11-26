<?php

namespace App\Services\Finance;

use App\Models\CollectiveOrder;
use App\Models\PlatformCommission;
use App\Models\SupplierPayable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class FinancialOrderAccountingService
{
    public function __construct(
        private readonly SupplierPayableService $payables,
        private readonly PlatformCommissionService $commissions,
        private readonly FinancialPeriodService $periods,
        private readonly FinancialAuditService $audit
    ) {
    }

    /**
     * Recognize supplier payable and platform commission.
     *
     * This method does not transfer money.
     * It creates accounting accruals only.
     */
    public function recognize(
        int $orderId,
        string $commissionRate,
        int $expenseAccountId,
        int $payableAccountId,
        int $commissionReceivableAccountId,
        int $commissionRevenueAccountId,
        string $idempotencyKey,
        ?int $actorId = null
    ): array {
        if (trim($idempotencyKey) === '') {
            throw new InvalidArgumentException(
                'Idempotency key is required.'
            );
        }

        if (
            !preg_match('/^\d+(\.\d{1,4})?$/', $commissionRate)
            || bccomp($commissionRate, '0', 4) < 0
            || bccomp($commissionRate, '100', 4) > 0
        ) {
            throw new InvalidArgumentException(
                'Commission rate must be between 0 and 100.'
            );
        }

        return DB::transaction(function () use (
            $orderId,
            $commissionRate,
            $expenseAccountId,
            $payableAccountId,
            $commissionReceivableAccountId,
            $commissionRevenueAccountId,
            $idempotencyKey,
            $actorId
        ) {
            $order = CollectiveOrder::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            if (
                !in_array(
                    $order->status,
                    [
                        'paid',
                        'confirmed',
                        'processing',
                        'completed',
                        'delivered',
                    ],
                    true
                )
            ) {
                throw new InvalidArgumentException(
                    'Order must be paid or confirmed before financial recognition.'
                );
            }

            $existingCommission = PlatformCommission::query()
                ->where('idempotency_key', 'order-commission:'.$idempotencyKey)
                ->first();

            $existingPayable = SupplierPayable::query()
                ->where('idempotency_key', 'order-payable:'.$idempotencyKey)
                ->first();

            if ($existingCommission && $existingPayable) {
                return [
                    'order' => $order,
                    'commission' => $existingCommission,
                    'payable' => $existingPayable,
                    'already_processed' => true,
                ];
            }

            $this->periods->assertPostingAllowed();

            $gross = bcadd((string) $order->total, '0', 4);

            if (bccomp($gross, '0', 4) <= 0) {
                throw new InvalidArgumentException(
                    'Order total must be positive.'
                );
            }

            $commissionAmount = bcdiv(
                bcmul($gross, $commissionRate, 8),
                '100',
                4
            );

            $supplierAmount = bcsub(
                $gross,
                $commissionAmount,
                4
            );

            if (bccomp($supplierAmount, '0', 4) < 0) {
                throw new InvalidArgumentException(
                    'Supplier payable cannot be negative.'
                );
            }

            $commission = $existingCommission;

            if (!$commission && bccomp($commissionAmount, '0', 4) > 0) {
                $commission = $this->commissions->accrue(
                    baseAmount: $gross,
                    rate: $commissionRate,
                    receivableAccountId: $commissionReceivableAccountId,
                    revenueAccountId: $commissionRevenueAccountId,
                    idempotencyKey: 'order-commission:'.$idempotencyKey,
                    currency: $order->currency,
                    supplierId: $order->supplier_id,
                    orderId: $order->id,
                    actorId: $actorId,
                    description: 'Commission for order '.$order->order_number
                );
            }

            $payable = $existingPayable;

            if (!$payable && bccomp($supplierAmount, '0', 4) > 0) {
                $payable = $this->payables->create(
                    supplierId: $order->supplier_id,
                    amount: $supplierAmount,
                    currency: $order->currency,
                    expenseAccountId: $expenseAccountId,
                    payableAccountId: $payableAccountId,
                    idempotencyKey: 'order-payable:'.$idempotencyKey,
                    actorId: $actorId,
                    description: 'Supplier payable for order '.$order->order_number
                );
            }

            $this->audit->record(
                event: 'order_financially_recognized',
                auditableType: CollectiveOrder::class,
                auditableId: $order->id,
                oldValues: [],
                newValues: [
                    'order_number' => $order->order_number,
                    'gross_amount' => $gross,
                    'commission_rate' => $commissionRate,
                    'commission_amount' => $commissionAmount,
                    'supplier_payable' => $supplierAmount,
                    'commission_id' => $commission?->id,
                    'payable_id' => $payable?->id,
                    'idempotency_key' => $idempotencyKey,
                ],
                actorId: $actorId
            );

            return [
                'order' => $order->refresh(),
                'commission' => $commission,
                'payable' => $payable,
                'gross_amount' => $gross,
                'commission_amount' => $commissionAmount,
                'supplier_payable' => $supplierAmount,
                'already_processed' => false,
            ];
        }, 3);
    }

    /**
     * Settle supplier payable through the existing double-entry service.
     */
    public function settleSupplier(
        int $payableId,
        string $amount,
        int $payableAccountId,
        int $cashAccountId,
        string $idempotencyKey,
        ?int $actorId = null,
        ?string $notes = null
    ) {
        return $this->payables->settle(
            payableId: $payableId,
            amount: $amount,
            payableAccountId: $payableAccountId,
            cashAccountId: $cashAccountId,
            idempotencyKey: $idempotencyKey,
            actorId: $actorId,
            notes: $notes
        );
    }
}

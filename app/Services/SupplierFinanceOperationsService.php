<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\SupplierPayable;
use App\Models\PlatformCommission;

class SupplierFinanceOperationsService
{
    public function submitInvoice(
        int $supplierId,
        string $invoiceNumber,
        float $grossAmount,
        float $taxAmount,
        string $currency,
        string $invoiceDate,
        ?string $dueDate,
        string $idempotencyKey,
        int $actorId,
        ?string $description = null
    ): array {
        return DB::transaction(function () use (
            $supplierId,
            $invoiceNumber,
            $grossAmount,
            $taxAmount,
            $currency,
            $invoiceDate,
            $dueDate,
            $idempotencyKey,
            $actorId,
            $description
        ) {
            $existing = DB::table('supplier_invoices')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return (array) $existing;
            }

            if ($grossAmount <= 0 || $taxAmount < 0 || $taxAmount > $grossAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'قيمة الفاتورة أو الضريبة غير صحيحة.',
                ]);
            }

            $supplierExists = DB::table('supplier_profiles')
                ->where('id', $supplierId)
                ->exists();

            if (!$supplierExists) {
                throw ValidationException::withMessages([
                    'supplier' => 'المورد غير موجود.',
                ]);
            }

            $id = DB::table('supplier_invoices')->insertGetId([
                'supplier_id' => $supplierId,
                'invoice_number' => $invoiceNumber,
                'idempotency_key' => $idempotencyKey,
                'gross_amount' => $grossAmount,
                'tax_amount' => $taxAmount,
                'net_amount' => $grossAmount - $taxAmount,
                'paid_amount' => 0,
                'currency' => strtoupper($currency),
                'status' => 'submitted',
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'description' => $description,
                'submitted_by' => $actorId,
                'metadata' => json_encode([
                    'created_by_service' => 'SupplierFinanceOperationsService',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (array) DB::table('supplier_invoices')->find($id);
        }, 3);
    }

    public function reviewInvoice(
        int $invoiceId,
        int $reviewerId,
        bool $approved,
        ?string $notes = null
    ): array {
        return DB::transaction(function () use (
            $invoiceId,
            $reviewerId,
            $approved,
            $notes
        ) {
            $invoice = DB::table('supplier_invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->first();

            if (!$invoice) {
                throw ValidationException::withMessages([
                    'invoice' => 'الفاتورة غير موجودة.',
                ]);
            }

            if ((int) $invoice->submitted_by === $reviewerId) {
                throw ValidationException::withMessages([
                    'reviewer' => 'لا يجوز لمقدم الفاتورة مراجعة فاتورته.',
                ]);
            }

            if ($invoice->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'الفاتورة ليست في حالة تسمح بالمراجعة.',
                ]);
            }

            DB::table('supplier_invoices')
                ->where('id', $invoiceId)
                ->update([
                    'status' => $approved ? 'approved' : 'rejected',
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                    'metadata' => json_encode([
                        'review_notes' => $notes,
                        'reviewed_by' => $reviewerId,
                    ]),
                    'updated_at' => now(),
                ]);

            return (array) DB::table('supplier_invoices')->find($invoiceId);
        }, 3);
    }

    public function recordPartialPayment(
        int $invoiceId,
        float $amount,
        string $currency,
        string $idempotencyKey,
        int $actorId,
        ?string $paymentMethod = null,
        ?string $externalReference = null
    ): array {
        return DB::transaction(function () use (
            $invoiceId,
            $amount,
            $currency,
            $idempotencyKey,
            $actorId,
            $paymentMethod,
            $externalReference
        ) {
            $existing = DB::table('supplier_invoice_payments')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return (array) $existing;
            }

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'مبلغ الدفعة يجب أن يكون أكبر من صفر.',
                ]);
            }

            $invoice = DB::table('supplier_invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->first();

            if (!$invoice || $invoice->status !== 'approved') {
                throw ValidationException::withMessages([
                    'invoice' => 'الفاتورة غير موجودة أو غير معتمدة.',
                ]);
            }

            if (strtoupper($currency) !== strtoupper($invoice->currency)) {
                throw ValidationException::withMessages([
                    'currency' => 'عملة الدفعة تختلف عن عملة الفاتورة.',
                ]);
            }

            $remaining = (float) $invoice->net_amount - (float) $invoice->paid_amount;

            if ($amount > $remaining + 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'الدفعة تتجاوز الرصيد المستحق.',
                ]);
            }

            $reference = 'SIP-' . Str::uuid();

            $paymentId = DB::table('supplier_invoice_payments')->insertGetId([
                'supplier_invoice_id' => $invoiceId,
                'supplier_payable_id' => $invoice->supplier_payable_id,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'payment_method' => $paymentMethod,
                'external_reference' => $externalReference,
                'status' => 'recorded',
                'processed_by' => $actorId,
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newPaid = (float) $invoice->paid_amount + $amount;
            $newStatus = $newPaid >= (float) $invoice->net_amount - 0.0001
                ? 'paid'
                : 'partially_paid';

            DB::table('supplier_invoices')
                ->where('id', $invoiceId)
                ->update([
                    'paid_amount' => $newPaid,
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]);

            return (array) DB::table('supplier_invoice_payments')
                ->find($paymentId);
        }, 3);
    }

    public function announceFee(
        ?int $supplierId,
        string $feeCode,
        string $name,
        string $calculationType,
        float $amount,
        string $currency,
        string $effectiveFrom,
        int $actorId,
        ?string $description = null
    ): array {
        if (!in_array($calculationType, ['fixed', 'percentage'], true)) {
            throw ValidationException::withMessages([
                'calculation_type' => 'نوع احتساب الرسوم غير صحيح.',
            ]);
        }

        if ($amount <= 0 || ($calculationType === 'percentage' && $amount > 100)) {
            throw ValidationException::withMessages([
                'amount' => 'قيمة الرسوم غير صحيحة.',
            ]);
        }

        return DB::transaction(function () use (
            $supplierId,
            $feeCode,
            $name,
            $calculationType,
            $amount,
            $currency,
            $effectiveFrom,
            $actorId,
            $description
        ) {
            $id = DB::table('supplier_fee_schedules')->insertGetId([
                'supplier_id' => $supplierId,
                'fee_code' => $feeCode,
                'name' => $name,
                'description' => $description,
                'calculation_type' => $calculationType,
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'effective_from' => $effectiveFrom,
                'status' => 'announced',
                'announced_at' => now(),
                'created_by' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (array) DB::table('supplier_fee_schedules')->find($id);
        }, 3);
    }

    public function supplierBalance(int $supplierId, string $currency = 'ILS'): array
    {
        $currency = strtoupper($currency);

        $payables = DB::table('supplier_payables')
            ->where('supplier_id', $supplierId)
            ->where('currency', $currency)
            ->selectRaw('
                COALESCE(SUM(gross_amount), 0) as total_payables,
                COALESCE(SUM(paid_amount), 0) as total_paid
            ')
            ->first();

        $commissions = DB::table('platform_commissions')
            ->where('supplier_id', $supplierId)
            ->where('currency', $currency)
            ->selectRaw('
                COALESCE(SUM(commission_amount), 0) as total_commissions
            ')
            ->first();

        $invoices = DB::table('supplier_invoices')
            ->where('supplier_id', $supplierId)
            ->where('currency', $currency)
            ->selectRaw('
                COALESCE(SUM(net_amount), 0) as invoice_total,
                COALESCE(SUM(paid_amount), 0) as invoice_paid
            ')
            ->first();

        return [
            'supplier_id' => $supplierId,
            'currency' => $currency,
            'total_payables' => (float) $payables->total_payables,
            'total_payables_paid' => (float) $payables->total_paid,
            'total_commissions' => (float) $commissions->total_commissions,
            'invoice_total' => (float) $invoices->invoice_total,
            'invoice_paid' => (float) $invoices->invoice_paid,
            'invoice_outstanding' =>
                (float) $invoices->invoice_total - (float) $invoices->invoice_paid,
        ];
    }

    public function generateStatement(
        int $supplierId,
        string $from,
        string $until,
        string $currency,
        int $actorId
    ): array {
        if ($from > $until) {
            throw ValidationException::withMessages([
                'period' => 'بداية الفترة يجب أن تسبق نهايتها.',
            ]);
        }

        return DB::transaction(function () use (
            $supplierId,
            $from,
            $until,
            $currency,
            $actorId
        ) {
            $currency = strtoupper($currency);

            $payables = DB::table('supplier_payables')
                ->where('supplier_id', $supplierId)
                ->where('currency', $currency)
                ->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->get();

            $commissions = DB::table('platform_commissions')
                ->where('supplier_id', $supplierId)
                ->where('currency', $currency)
                ->whereBetween('recognized_at', [
                    $from . ' 00:00:00',
                    $until . ' 23:59:59',
                ])
                ->get();

            $totalPayables = (float) $payables->sum('gross_amount');
            $totalPaid = (float) $payables->sum('paid_amount');
            $totalCommissions = (float) $commissions->sum('commission_amount');

            $snapshot = [
                'supplier_id' => $supplierId,
                'period_from' => $from,
                'period_until' => $until,
                'currency' => $currency,
                'payables' => $payables->toArray(),
                'commissions' => $commissions->toArray(),
                'generated_at' => now()->toISOString(),
            ];

            $number = 'STM-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));

            $id = DB::table('supplier_statement_exports')->insertGetId([
                'supplier_id' => $supplierId,
                'statement_number' => $number,
                'period_from' => $from,
                'period_until' => $until,
                'currency' => $currency,
                'opening_balance' => 0,
                'total_payables' => $totalPayables,
                'total_commissions' => $totalCommissions,
                'total_paid' => $totalPaid,
                'closing_balance' => $totalPayables - $totalPaid - $totalCommissions,
                'status' => 'generated',
                'generated_by' => $actorId,
                'snapshot' => json_encode($snapshot),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (array) DB::table('supplier_statement_exports')->find($id);
        }, 3);
    }
}

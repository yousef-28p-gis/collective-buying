<?php

namespace App\Http\Controllers;

use App\Services\SupplierFinanceOperationsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SupplierFinanceController extends Controller
{
    public function __construct(
        private SupplierFinanceOperationsService $finance
    ) {}

    public function balance(Request $request, int $supplierId): JsonResponse
    {
        return response()->json(
            $this->finance->supplierBalance(
                $supplierId,
                $request->query('currency', 'ILS')
            )
        );
    }

    public function statement(Request $request, int $supplierId): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'currency' => ['required', 'string', 'size:3'],
        ]);

        return response()->json(
            $this->finance->generateStatement(
                $supplierId,
                $data['from'],
                $data['until'],
                $data['currency'],
                (int) $request->user()->id
            )
        );
    }

    public function submitInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'gross_amount' => ['required', 'numeric', 'gt:0'],
            'tax_amount' => ['required', 'numeric', 'gte:0'],
            'currency' => ['required', 'string', 'size:3'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'idempotency_key' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]);

        $invoice = $this->finance->submitInvoice(
            $data['supplier_id'],
            $data['invoice_number'],
            (float) $data['gross_amount'],
            (float) $data['tax_amount'],
            $data['currency'],
            $data['invoice_date'],
            $data['due_date'] ?? null,
            $data['idempotency_key'],
            (int) $request->user()->id,
            $data['description'] ?? null
        );

        return response()->json($invoice, 201);
    }

    public function reviewInvoice(Request $request, int $invoiceId): JsonResponse
    {
        $data = $request->validate([
            'approved' => ['required', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->finance->reviewInvoice(
                $invoiceId,
                (int) $request->user()->id,
                $data['approved'],
                $data['notes'] ?? null
            )
        );
    }

    public function recordPayment(Request $request, int $invoiceId): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'idempotency_key' => ['required', 'string', 'max:150'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'external_reference' => ['nullable', 'string', 'max:150'],
        ]);

        return response()->json(
            $this->finance->recordPartialPayment(
                $invoiceId,
                (float) $data['amount'],
                $data['currency'],
                $data['idempotency_key'],
                (int) $request->user()->id,
                $data['payment_method'] ?? null,
                $data['external_reference'] ?? null
            )
        );
    }
}

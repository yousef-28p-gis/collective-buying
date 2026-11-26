<?php

namespace App\Http\Controllers;

use App\Services\PhaseFOperationsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PhaseFOperationsController extends Controller
{
    public function __construct(
        private PhaseFOperationsService $operations
    ) {}

    public function orders(Request $request): JsonResponse
    {
        return response()->json(
            $this->operations->listOrders($request->only([
                'status', 'supplier_id', 'from', 'until', 'per_page',
            ]))
        );
    }

    public function groups(Request $request): JsonResponse
    {
        return response()->json(
            $this->operations->listGroups($request->only([
                'status', 'per_page',
            ]))
        );
    }

    public function disputes(Request $request): JsonResponse
    {
        return response()->json(
            $this->operations->listDisputes($request->only(['status']))
        );
    }

    public function documents(Request $request): JsonResponse
    {
        return response()->json(
            $this->operations->listDocuments($request->only([
                'status', 'per_page',
            ]))
        );
    }

    public function updateProduct(Request $request, int $productId): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'string', 'max:40'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        return response()->json(
            $this->operations->updateProduct(
                $productId,
                $data,
                (int) $request->user()->id
            )
        );
    }

    public function reviewDocument(Request $request, int $documentId): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        return response()->json(
            $this->operations->reviewMemberDocument(
                $documentId,
                (int) $request->user()->id,
                $data['decision'],
                $data['notes'] ?? null
            )
        );
    }

    public function updateOrder(Request $request, int $orderId): JsonResponse
    {
        $data = $request->validate([
            'status' => [
                'required',
                'in:pending_payment,paid,processing,shipped,delivered,cancelled',
            ],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json(
            $this->operations->updateOrderStatus(
                $orderId,
                $data['status'],
                (int) $request->user()->id,
                $data['reason'] ?? null
            )
        );
    }
}

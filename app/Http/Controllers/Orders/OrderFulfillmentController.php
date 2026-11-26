<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderFulfillmentController extends Controller
{
    public function __construct(private OrderFulfillmentService $service) {}

    public function createPurchaseOrder(Request $request)
    {
        $data = $request->validate([
            'order_ids' => ['required', 'array', 'min:1', 'max:200'],
            'order_ids.*' => ['required', 'integer', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:150'],
        ]);

        return response()->json([
            'data' => $this->service->createPurchaseOrder(
                $data['order_ids'],
                (int) $request->user()->id,
                $data['idempotency_key']
            )
        ], 201);
    }

    public function supplierRespond(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:accept,reject'],
            'items' => ['sometimes', 'array'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:0'],
            'items.*.notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supplier = DB::table('supplier_profiles')
            ->where('user_id', $request->user()->id)->first();

        abort_unless($supplier, 403, 'حساب المورد غير موجود.');

        return response()->json([
            'data' => $this->service->supplierRespond(
                $id,
                (int) $supplier->id,
                $data['decision'],
                $data['items'] ?? [],
                $data['notes'] ?? null
            )
        ]);
    }

    public function createShipment(Request $request, int $id)
    {
        $data = $request->validate([
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'integer', 'min:0'],
            'carrier' => ['nullable', 'string', 'max:150'],
            'tracking_number' => ['nullable', 'string', 'max:150'],
        ]);

        return response()->json([
            'data' => $this->service->createShipment(
                $id,
                (int) $request->user()->id,
                $data['quantities'],
                $data['carrier'] ?? null,
                $data['tracking_number'] ?? null
            )
        ], 201);
    }

    public function markShipped(Request $request, int $id)
    {
        return response()->json([
            'data' => $this->service->markShipmentShipped($id, (int) $request->user()->id)
        ]);
    }

    public function confirmDelivery(Request $request, int $id)
    {
        $data = $request->validate([
            'received_quantity' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:received,partial,not_received,damaged'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json([
            'data' => $this->service->confirmDelivery(
                $id,
                (int) $request->user()->id,
                $data['received_quantity'],
                $data['status'],
                $data['notes'] ?? null
            )
        ]);
    }

    public function requestReturn(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:3000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json([
            'data' => $this->service->requestReturn(
                $id,
                (int) $request->user()->id,
                $data['reason'],
                $data['items'],
                $data['description'] ?? null
            )
        ], 201);
    }

    public function reviewReturn(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json([
            'data' => $this->service->reviewReturn(
                $id,
                (int) $request->user()->id,
                $data['decision'],
                $data['notes'] ?? null
            )
        ]);
    }

    public function timeline(Request $request, int $id)
    {
        $manage = $request->user()->can('orders.manage');

        return response()->json([
            'data' => $this->service->orderTimeline(
                $id,
                (int) $request->user()->id,
                $manage
            )
        ]);
    }
}

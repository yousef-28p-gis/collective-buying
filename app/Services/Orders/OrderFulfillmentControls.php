<?php

namespace App\Services\Orders;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentControls
{
    private function error(string $message): never
    {
        throw ValidationException::withMessages([
            'fulfillment' => $message,
        ]);
    }

    private function event(
        int $orderId,
        ?int $actorId,
        string $event,
        ?string $from,
        ?string $to,
        array $metadata = []
    ): void {
        DB::table('collective_order_events')->insert([
            'collective_order_id' => $orderId,
            'actor_id' => $actorId,
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'description' => null,
            'metadata' => json_encode($metadata),
            'created_at' => now(),
        ]);
    }

    private function order(int $id, bool $lock = false): object
    {
        $query = DB::table('collective_orders')->where('id', $id);

        if ($lock) {
            $query->lockForUpdate();
        }

        $order = $query->first();

        if (!$order) {
            $this->error('الطلب غير موجود.');
        }

        return $order;
    }

    /**
     * Sum quantities already dispatched for one purchase-order item.
     */
    private function shippedQuantity(int $itemId): int
    {
        return (int) DB::table('order_shipment_items')
            ->join(
                'order_shipments',
                'order_shipments.id',
                '=',
                'order_shipment_items.shipment_id'
            )
            ->where('order_shipment_items.purchase_order_item_id', $itemId)
            ->whereIn('order_shipments.status', ['shipped', 'delivered'])
            ->sum('order_shipment_items.quantity');
    }

    private function receivedQuantity(int $orderId): int
    {
        return (int) DB::table('order_delivery_confirmations')
            ->where('collective_order_id', $orderId)
            ->whereIn('status', ['received', 'partial'])
            ->sum('received_quantity');
    }

    public function createShipment(
        int $purchaseOrderId,
        int $actorId,
        array $quantities,
        string $idempotencyKey,
        ?string $carrier = null,
        ?string $tracking = null
    ): object {
        return DB::transaction(function () use (
            $purchaseOrderId,
            $actorId,
            $quantities,
            $idempotencyKey,
            $carrier,
            $tracking
        ) {
            $existing = DB::table('order_shipments')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            $po = DB::table('supplier_purchase_orders')
                ->where('id', $purchaseOrderId)
                ->lockForUpdate()
                ->first();

            if (!$po || !in_array($po->status, ['accepted', 'partially_shipped'], true)) {
                $this->error('أمر الشراء غير جاهز للشحن.');
            }

            $lines = DB::table('supplier_purchase_order_items')
                ->where('purchase_order_id', $purchaseOrderId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                $this->error('أمر الشراء لا يحتوي على أصناف.');
            }

            $shipmentId = DB::table('order_shipments')->insertGetId([
                'purchase_order_id' => $purchaseOrderId,
                'created_by' => $actorId,
                'carrier' => $carrier,
                'tracking_number' => $tracking,
                'status' => 'preparing',
                'idempotency_key' => $idempotencyKey,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $added = 0;

            foreach ($lines as $line) {
                $requested = (int) ($quantities[$line->id] ?? 0);

                if ($requested < 0) {
                    $this->error('كمية الشحن لا يمكن أن تكون سالبة.');
                }

                if ($requested === 0) {
                    continue;
                }

                if ($line->status === 'rejected' || $line->status === 'unavailable') {
                    $this->error('لا يمكن شحن صنف مرفوض أو غير متوفر.');
                }

                $confirmed = (int) ($line->confirmed_quantity ?? 0);
                $alreadyShipped = $this->shippedQuantity((int) $line->id);
                $remaining = $confirmed - $alreadyShipped;

                if ($requested > $remaining) {
                    $this->error(
                        "كمية الشحن تتجاوز المتبقي للصنف رقم {$line->id}. المتبقي: {$remaining}"
                    );
                }

                DB::table('order_shipment_items')->insert([
                    'shipment_id' => $shipmentId,
                    'purchase_order_item_id' => $line->id,
                    'quantity' => $requested,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $added++;
            }

            if ($added === 0) {
                $this->error('يجب إضافة كمية واحدة على الأقل للشحنة.');
            }

            return DB::table('order_shipments')->find($shipmentId);
        }, 3);
    }

    public function dispatchShipment(int $shipmentId, int $actorId): object
    {
        return DB::transaction(function () use ($shipmentId, $actorId) {
            $shipment = DB::table('order_shipments')
                ->where('id', $shipmentId)
                ->lockForUpdate()
                ->first();

            if (!$shipment || $shipment->status !== 'preparing') {
                $this->error('الشحنة غير موجودة أو تمت معالجتها.');
            }

            $items = DB::table('order_shipment_items')
                ->where('shipment_id', $shipmentId)
                ->get();

            if ($items->isEmpty()) {
                $this->error('لا يمكن إرسال شحنة فارغة.');
            }

            foreach ($items as $item) {
                $line = DB::table('supplier_purchase_order_items')
                    ->where('id', $item->purchase_order_item_id)
                    ->lockForUpdate()
                    ->first();

                if (!$line) {
                    $this->error('أحد أصناف الشحنة غير موجود.');
                }

                $order = $this->order((int) $line->collective_order_id, true);

                $total = $this->shippedQuantity((int) $line->id);

                if ($total > (int) $line->confirmed_quantity) {
                    $this->error('تم تجاوز الكمية المؤكدة أثناء معالجة الشحنة.');
                }

                $this->event(
                    (int) $order->id,
                    $actorId,
                    'shipment_dispatched',
                    $order->status,
                    $order->status,
                    [
                        'shipment_id' => $shipmentId,
                        'shipment_item_id' => $item->id,
                        'quantity' => (int) $item->quantity,
                    ]
                );
            }

            DB::table('order_shipments')->where('id', $shipmentId)->update([
                'status' => 'shipped',
                'shipped_at' => now(),
                'updated_at' => now(),
            ]);

            $po = DB::table('supplier_purchase_orders')
                ->where('id', $shipment->purchase_order_id)
                ->first();

            $allLines = DB::table('supplier_purchase_order_items')
                ->where('purchase_order_id', $po->id)
                ->get();

            $allComplete = true;
            $anyShipped = false;

            foreach ($allLines as $line) {
                $shipped = $this->shippedQuantity((int) $line->id);
                $confirmed = (int) ($line->confirmed_quantity ?? 0);

                if ($shipped > 0) {
                    $anyShipped = true;
                }

                if ($shipped < $confirmed) {
                    $allComplete = false;
                }
            }

            DB::table('supplier_purchase_orders')->where('id', $po->id)->update([
                'status' => $allComplete ? 'shipped' : 'partially_shipped',
                'updated_at' => now(),
            ]);

            return DB::table('order_shipments')->find($shipmentId);
        }, 3);
    }

    public function confirmDelivery(
        int $orderId,
        int $userId,
        int $quantity,
        string $status,
        string $idempotencyKey,
        ?string $notes = null
    ): object {
        return DB::transaction(function () use (
            $orderId,
            $userId,
            $quantity,
            $status,
            $idempotencyKey,
            $notes
        ) {
            $existing = DB::table('order_delivery_confirmations')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                if (
                    (int) $existing->collective_order_id !== $orderId ||
                    (int) $existing->confirmed_by !== $userId
                ) {
                    $this->error('مفتاح العملية مستخدم في عملية أخرى.');
                }

                return $existing;
            }

            $order = $this->order($orderId, true);

            if ((int) $order->user_id !== $userId) {
                $this->error('لا تملك صلاحية تأكيد هذا الطلب.');
            }

            if (!in_array($order->status, ['shipped', 'partially_shipped'], true)) {
                $this->error('الطلب غير جاهز لتأكيد الاستلام.');
            }

            if (!in_array($status, ['received', 'partial', 'not_received', 'damaged'], true)) {
                $this->error('حالة الاستلام غير صحيحة.');
            }

            if ($quantity < 0) {
                $this->error('الكمية المستلمة غير صحيحة.');
            }

            $orderItems = DB::table('collective_order_items')
                ->where('collective_order_id', $orderId)
                ->get();

            $maximumOrderQuantity = $orderItems->isNotEmpty()
                ? (int) $orderItems->sum('quantity')
                : (int) $order->quantity;

            $alreadyReceived = $this->receivedQuantity($orderId);

            $shipped = DB::table('supplier_purchase_order_items')
                ->join(
                    'order_shipment_items',
                    'order_shipment_items.purchase_order_item_id',
                    '=',
                    'supplier_purchase_order_items.id'
                )
                ->join(
                    'order_shipments',
                    'order_shipments.id',
                    '=',
                    'order_shipment_items.shipment_id'
                )
                ->where('supplier_purchase_order_items.collective_order_id', $orderId)
                ->whereIn('order_shipments.status', ['shipped', 'delivered'])
                ->sum('order_shipment_items.quantity');

            $remainingShipped = (int) $shipped - $alreadyReceived;

            if ($quantity > $remainingShipped) {
                $this->error(
                    "الكمية المستلمة تتجاوز الكمية المشحونة المتبقية: {$remainingShipped}"
                );
            }

            if ($alreadyReceived + $quantity > $maximumOrderQuantity) {
                $this->error('إجمالي الكمية المستلمة يتجاوز كمية الطلب.');
            }

            $id = DB::table('order_delivery_confirmations')->insertGetId([
                'collective_order_id' => $orderId,
                'confirmed_by' => $userId,
                'status' => $status,
                'received_quantity' => $quantity,
                'notes' => $notes,
                'idempotency_key' => $idempotencyKey,
                'confirmed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newTotal = $alreadyReceived + $quantity;

            if ($status === 'received' && $newTotal >= $maximumOrderQuantity) {
                DB::table('collective_orders')->where('id', $orderId)->update([
                    'status' => 'delivered',
                    'updated_at' => now(),
                ]);

                $this->event(
                    $orderId,
                    $userId,
                    'delivery_completed',
                    $order->status,
                    'delivered',
                    ['received_quantity' => $newTotal]
                );
            } else {
                $this->event(
                    $orderId,
                    $userId,
                    'delivery_partially_confirmed',
                    $order->status,
                    $order->status,
                    [
                        'received_quantity' => $quantity,
                        'total_received' => $newTotal,
                        'delivery_status' => $status,
                    ]
                );
            }

            return DB::table('order_delivery_confirmations')->find($id);
        }, 3);
    }

    public function requestReturn(
        int $orderId,
        int $userId,
        string $reason,
        array $items,
        string $idempotencyKey,
        ?string $description = null
    ): object {
        return DB::transaction(function () use (
            $orderId,
            $userId,
            $reason,
            $items,
            $idempotencyKey,
            $description
        ) {
            $existing = DB::table('order_return_requests')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                if (
                    (int) $existing->collective_order_id !== $orderId ||
                    (int) $existing->user_id !== $userId
                ) {
                    $this->error('مفتاح الإرجاع مستخدم في طلب آخر.');
                }

                return $existing;
            }

            $order = $this->order($orderId, true);

            if ((int) $order->user_id !== $userId) {
                $this->error('لا تملك صلاحية طلب إرجاع هذا الطلب.');
            }

            if ($order->status !== 'delivered') {
                $this->error('يجب أن يكون الطلب مستلماً قبل طلب الإرجاع.');
            }

            if (!$items) {
                $this->error('حدد صنفاً واحداً على الأقل.');
            }

            $active = DB::table('order_return_requests')
                ->where('collective_order_id', $orderId)
                ->whereIn('status', ['pending', 'approved'])
                ->exists();

            if ($active) {
                $this->error('يوجد طلب إرجاع مفتوح لهذا الطلب.');
            }

            $returnId = DB::table('order_return_requests')->insertGetId([
                'collective_order_id' => $orderId,
                'user_id' => $userId,
                'reason' => $reason,
                'description' => $description,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
                'requested_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($items as $itemId => $quantity) {
                $line = DB::table('collective_order_items')
                    ->where('id', (int) $itemId)
                    ->where('collective_order_id', $orderId)
                    ->first();

                $quantity = (int) $quantity;

                if (!$line || $quantity < 1) {
                    $this->error('بيانات صنف الإرجاع غير صحيحة.');
                }

                $previouslyReturned = (int) DB::table('order_return_items')
                    ->join(
                        'order_return_requests',
                        'order_return_requests.id',
                        '=',
                        'order_return_items.return_request_id'
                    )
                    ->where('order_return_items.collective_order_item_id', $itemId)
                    ->whereIn('order_return_requests.status', ['pending', 'approved', 'completed'])
                    ->sum('order_return_items.quantity');

                $remaining = (int) $line->quantity - $previouslyReturned;

                if ($quantity > $remaining) {
                    $this->error("كمية الإرجاع تتجاوز المتاح للصنف {$itemId}.");
                }

                DB::table('order_return_items')->insert([
                    'return_request_id' => $returnId,
                    'collective_order_item_id' => $itemId,
                    'quantity' => $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('collective_orders')->where('id', $orderId)->update([
                'status' => 'return_requested',
                'updated_at' => now(),
            ]);

            $this->event(
                $orderId,
                $userId,
                'return_requested',
                'delivered',
                'return_requested',
                ['return_request_id' => $returnId]
            );

            return DB::table('order_return_requests')->find($returnId);
        }, 3);
    }

    public function reviewReturn(
        int $returnId,
        int $reviewerId,
        string $decision,
        ?string $notes = null
    ): object {
        return DB::transaction(function () use ($returnId, $reviewerId, $decision, $notes) {
            $request = DB::table('order_return_requests')
                ->where('id', $returnId)
                ->lockForUpdate()
                ->first();

            if (!$request || $request->status !== 'pending') {
                $this->error('طلب الإرجاع غير موجود أو تمت مراجعته.');
            }

            if (!in_array($decision, ['approve', 'reject'], true)) {
                $this->error('قرار الإرجاع غير صحيح.');
            }

            $order = $this->order((int) $request->collective_order_id, true);

            $newStatus = $decision === 'approve' ? 'approved' : 'rejected';

            DB::table('order_return_requests')->where('id', $returnId)->update([
                'status' => $newStatus,
                'reviewed_by' => $reviewerId,
                'review_notes' => $notes,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

            if ($decision === 'reject') {
                DB::table('collective_orders')->where('id', $order->id)->update([
                    'status' => 'delivered',
                    'updated_at' => now(),
                ]);
            }

            $this->event(
                (int) $order->id,
                $reviewerId,
                'return_' . $newStatus,
                $order->status,
                $decision === 'reject' ? 'delivered' : 'return_requested',
                ['return_request_id' => $returnId]
            );

            return DB::table('order_return_requests')->find($returnId);
        }, 3);
    }

    public function completeReturn(int $returnId, int $reviewerId): object
    {
        return DB::transaction(function () use ($returnId, $reviewerId) {
            $request = DB::table('order_return_requests')
                ->where('id', $returnId)
                ->lockForUpdate()
                ->first();

            if (!$request || $request->status !== 'approved') {
                $this->error('يجب الموافقة على الإرجاع أولاً.');
            }

            DB::table('order_return_requests')->where('id', $returnId)->update([
                'status' => 'completed',
                'reviewed_by' => $reviewerId,
                'updated_at' => now(),
            ]);

            $this->event(
                (int) $request->collective_order_id,
                $reviewerId,
                'return_completed',
                'return_requested',
                'return_completed',
                ['return_request_id' => $returnId]
            );

            return DB::table('order_return_requests')->find($returnId);
        }, 3);
    }
}

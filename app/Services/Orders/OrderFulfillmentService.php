<?php

namespace App\Services\Orders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class OrderFulfillmentService
{
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }

    private function event(
        int $orderId,
        ?int $actorId,
        string $event,
        ?string $from = null,
        ?string $to = null,
        array $metadata = []
    ): void {
        DB::table('collective_order_events')->insert([
            'collective_order_id' => $orderId,
            'actor_id' => $actorId,
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'metadata' => json_encode($metadata),
            'created_at' => now(),
        ]);
    }

    private function transition(object $order, string $to, ?int $actorId, string $event): void
    {
        $from = $order->status;

        $allowed = [
            'pending_payment' => ['paid', 'cancelled'],
            'paid' => ['procurement_pending', 'processing', 'cancelled'],
            'confirmed' => ['procurement_pending', 'processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'procurement_pending' => ['processing', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => ['return_requested'],
            'return_requested' => ['delivered', 'returned'],
        ];

        if (!in_array($to, $allowed[$from] ?? [], true)) {
            $this->fail("انتقال حالة الطلب غير مسموح: {$from} → {$to}");
        }

        DB::table('collective_orders')->where('id', $order->id)->update([
            'status' => $to,
            'updated_at' => now(),
        ]);

        $this->event((int) $order->id, $actorId, $event, $from, $to);
    }

    public function createPurchaseOrder(array $orderIds, int $actorId, string $idempotencyKey): object
    {
        return DB::transaction(function () use ($orderIds, $actorId, $idempotencyKey) {
            $existing = DB::table('supplier_purchase_orders')
                ->where('idempotency_key', $idempotencyKey)->first();

            if ($existing) {
                return $existing;
            }

            $ids = array_values(array_unique(array_map('intval', $orderIds)));
            if (!$ids) {
                $this->fail('يجب تحديد طلب واحد على الأقل.');
            }

            $orders = DB::table('collective_orders')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($orders->count() !== count($ids)) {
                $this->fail('بعض الطلبات المحددة غير موجودة.');
            }

            $first = $orders->first();
            $supplierId = (int) $first->supplier_id;
            $currency = $first->currency;

            foreach ($orders as $order) {
                if ((int) $order->supplier_id !== $supplierId || $order->currency !== $currency) {
                    $this->fail('يجب أن تكون الطلبات لمورد واحد وبعملة واحدة.');
                }

                if (!in_array($order->status, ['paid', 'confirmed', 'processing'], true)) {
                    $this->fail("الطلب {$order->id} غير جاهز للشراء من المورد.");
                }
            }

            $number = 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
            $poId = DB::table('supplier_purchase_orders')->insertGetId([
                'supplier_id' => $supplierId,
                'created_by' => $actorId,
                'purchase_order_number' => $number,
                'idempotency_key' => $idempotencyKey,
                'currency' => $currency,
                'subtotal' => 0,
                'status' => 'issued',
                'issued_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $subtotal = 0;

            foreach ($orders as $order) {
                $line = (float) $order->quantity * (float) $order->unit_price;
                $subtotal += $line;

                DB::table('supplier_purchase_order_items')->insert([
                    'purchase_order_id' => $poId,
                    'collective_order_id' => $order->id,
                    'product_id' => $order->product_id,
                    'quantity' => $order->quantity,
                    'confirmed_quantity' => null,
                    'unit_price' => $order->unit_price,
                    'line_total' => $line,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->transition($order, 'procurement_pending', $actorId, 'purchase_order_issued');
            }

            DB::table('supplier_purchase_orders')->where('id', $poId)->update([
                'subtotal' => $subtotal,
                'updated_at' => now(),
            ]);

            return DB::table('supplier_purchase_orders')->find($poId);
        }, 3);
    }

    public function supplierRespond(
        int $purchaseOrderId,
        int $supplierId,
        string $decision,
        array $items = [],
        ?string $notes = null
    ): object {
        return DB::transaction(function () use ($purchaseOrderId, $supplierId, $decision, $items, $notes) {
            $po = DB::table('supplier_purchase_orders')
                ->where('id', $purchaseOrderId)->lockForUpdate()->first();

            if (!$po || (int) $po->supplier_id !== $supplierId) {
                $this->fail('أمر الشراء غير موجود أو لا يتبع لهذا المورد.');
            }

            if ($po->status !== 'issued') {
                $this->fail('تمت معالجة رد المورد مسبقاً.');
            }

            if ($decision === 'reject') {
                DB::table('supplier_purchase_orders')->where('id', $po->id)->update([
                    'status' => 'rejected',
                    'rejected_at' => now(),
                    'notes' => $notes,
                    'updated_at' => now(),
                ]);

                $lines = DB::table('supplier_purchase_order_items')
                    ->where('purchase_order_id', $po->id)->get();

                foreach ($lines as $line) {
                    DB::table('supplier_purchase_order_items')->where('id', $line->id)
                        ->update(['status' => 'rejected', 'supplier_notes' => $notes, 'updated_at' => now()]);

                    $order = DB::table('collective_orders')->where('id', $line->collective_order_id)
                        ->lockForUpdate()->first();

                    if ($order && $order->status === 'procurement_pending') {
                        DB::table('collective_orders')->where('id', $order->id)->update([
                            'status' => 'paid',
                            'updated_at' => now(),
                        ]);
                        $this->event((int) $order->id, $supplierId, 'supplier_rejected_purchase_order',
                            'procurement_pending', 'paid');
                    }
                }

                return DB::table('supplier_purchase_orders')->find($po->id);
            }

            if ($decision !== 'accept') {
                $this->fail('قرار المورد يجب أن يكون accept أو reject.');
            }

            $lines = DB::table('supplier_purchase_order_items')
                ->where('purchase_order_id', $po->id)->lockForUpdate()->get();

            foreach ($lines as $line) {
                $response = $items[$line->id] ?? [];
                $confirmed = (int) ($response['quantity'] ?? $line->quantity);

                if ($confirmed < 0 || $confirmed > (int) $line->quantity) {
                    $this->fail('الكمية المؤكدة يجب ألا تتجاوز الكمية المطلوبة.');
                }

                DB::table('supplier_purchase_order_items')->where('id', $line->id)->update([
                    'confirmed_quantity' => $confirmed,
                    'status' => $confirmed === 0 ? 'unavailable' :
                        ($confirmed < $line->quantity ? 'partially_confirmed' : 'confirmed'),
                    'supplier_notes' => $response['notes'] ?? null,
                    'updated_at' => now(),
                ]);
            }

            DB::table('supplier_purchase_orders')->where('id', $po->id)->update([
                'status' => 'accepted',
                'accepted_at' => now(),
                'notes' => $notes,
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                $order = DB::table('collective_orders')->where('id', $line->collective_order_id)
                    ->lockForUpdate()->first();

                if ($order && $order->status === 'procurement_pending') {
                    DB::table('collective_orders')->where('id', $order->id)->update([
                        'status' => 'processing',
                        'updated_at' => now(),
                    ]);
                    $this->event((int) $order->id, $supplierId, 'supplier_accepted_order',
                        'procurement_pending', 'processing');
                }
            }

            return DB::table('supplier_purchase_orders')->find($po->id);
        }, 3);
    }

    public function createShipment(
        int $purchaseOrderId,
        int $actorId,
        array $quantities,
        ?string $carrier = null,
        ?string $trackingNumber = null
    ): object {
        return DB::transaction(function () use ($purchaseOrderId, $actorId, $quantities, $carrier, $trackingNumber) {
            $po = DB::table('supplier_purchase_orders')
                ->where('id', $purchaseOrderId)->lockForUpdate()->first();

            if (!$po || $po->status !== 'accepted') {
                $this->fail('لا يمكن إنشاء شحنة قبل قبول أمر الشراء.');
            }

            $lines = DB::table('supplier_purchase_order_items')
                ->where('purchase_order_id', $po->id)->lockForUpdate()->get();

            $shipmentId = DB::table('order_shipments')->insertGetId([
                'purchase_order_id' => $po->id,
                'created_by' => $actorId,
                'carrier' => $carrier,
                'tracking_number' => $trackingNumber,
                'status' => 'preparing',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                $qty = (int) ($quantities[$line->id] ?? 0);
                $maximum = (int) ($line->confirmed_quantity ?? 0);

                if ($qty < 0 || $qty > $maximum) {
                    $this->fail('كمية الشحن غير صحيحة.');
                }

                if ($qty > 0) {
                    DB::table('order_shipment_items')->insert([
                        'shipment_id' => $shipmentId,
                        'purchase_order_item_id' => $line->id,
                        'quantity' => $qty,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            if (DB::table('order_shipment_items')->where('shipment_id', $shipmentId)->count() === 0) {
                $this->fail('يجب إضافة صنف واحد على الأقل للشحنة.');
            }

            return DB::table('order_shipments')->find($shipmentId);
        }, 3);
    }

    public function markShipmentShipped(int $shipmentId, int $actorId): object
    {
        return DB::transaction(function () use ($shipmentId, $actorId) {
            $shipment = DB::table('order_shipments')->where('id', $shipmentId)
                ->lockForUpdate()->first();

            if (!$shipment || $shipment->status !== 'preparing') {
                $this->fail('الشحنة غير موجودة أو ليست في حالة التجهيز.');
            }

            DB::table('order_shipments')->where('id', $shipmentId)->update([
                'status' => 'shipped',
                'shipped_at' => now(),
                'updated_at' => now(),
            ]);

            $items = DB::table('order_shipment_items')
                ->where('shipment_id', $shipmentId)->get();

            foreach ($items as $item) {
                $line = DB::table('supplier_purchase_order_items')->find($item->purchase_order_item_id);
                if (!$line) {
                    continue;
                }

                $order = DB::table('collective_orders')->where('id', $line->collective_order_id)
                    ->lockForUpdate()->first();

                if ($order && $order->status === 'processing') {
                    $this->transition($order, 'shipped', $actorId, 'order_shipped');
                }
            }

            return DB::table('order_shipments')->find($shipmentId);
        }, 3);
    }

    public function confirmDelivery(
        int $orderId,
        int $userId,
        int $receivedQuantity,
        string $deliveryStatus,
        ?string $notes = null
    ): object {
        return DB::transaction(function () use ($orderId, $userId, $receivedQuantity, $deliveryStatus, $notes) {
            $order = DB::table('collective_orders')->where('id', $orderId)
                ->lockForUpdate()->first();

            if (!$order || (int) $order->user_id !== $userId) {
                $this->fail('الطلب غير موجود أو لا يتبع لحسابك.');
            }

            if ($order->status !== 'shipped') {
                $this->fail('لا يمكن تأكيد الاستلام قبل شحن الطلب.');
            }

            if (!in_array($deliveryStatus, ['received', 'partial', 'not_received', 'damaged'], true)) {
                $this->fail('حالة الاستلام غير صحيحة.');
            }

            if ($receivedQuantity < 0 || $receivedQuantity > (int) $order->quantity) {
                $this->fail('الكمية المستلمة غير صحيحة.');
            }

            $id = DB::table('order_delivery_confirmations')->insertGetId([
                'collective_order_id' => $orderId,
                'confirmed_by' => $userId,
                'status' => $deliveryStatus,
                'received_quantity' => $receivedQuantity,
                'notes' => $notes,
                'confirmed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($deliveryStatus === 'received' && $receivedQuantity === (int) $order->quantity) {
                $this->transition($order, 'delivered', $userId, 'delivery_confirmed');
            } else {
                $this->event($orderId, $userId, 'delivery_issue_reported', 'shipped', 'shipped', [
                    'delivery_status' => $deliveryStatus,
                    'received_quantity' => $receivedQuantity,
                ]);
            }

            return DB::table('order_delivery_confirmations')->find($id);
        }, 3);
    }

    public function requestReturn(
        int $orderId,
        int $userId,
        string $reason,
        array $items,
        ?string $description = null
    ): object {
        return DB::transaction(function () use ($orderId, $userId, $reason, $items, $description) {
            $order = DB::table('collective_orders')->where('id', $orderId)
                ->lockForUpdate()->first();

            if (!$order || (int) $order->user_id !== $userId) {
                $this->fail('الطلب غير موجود أو لا يتبع لحسابك.');
            }

            if (!in_array($order->status, ['delivered', 'shipped'], true)) {
                $this->fail('لا يمكن طلب إرجاع هذا الطلب في حالته الحالية.');
            }

            if (DB::table('order_return_requests')->where('collective_order_id', $orderId)
                ->whereIn('status', ['pending', 'approved'])->exists()) {
                $this->fail('يوجد طلب إرجاع مفتوح لهذا الطلب.');
            }

            if (!$items) {
                $this->fail('يجب تحديد صنف واحد على الأقل للإرجاع.');
            }

            $returnId = DB::table('order_return_requests')->insertGetId([
                'collective_order_id' => $orderId,
                'user_id' => $userId,
                'reason' => $reason,
                'description' => $description,
                'status' => 'pending',
                'requested_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($items as $itemId => $quantity) {
                $quantity = (int) $quantity;
                $line = DB::table('collective_order_items')
                    ->where('id', (int) $itemId)
                    ->where('collective_order_id', $orderId)->first();

                if (!$line || $quantity < 1 || $quantity > (int) $line->quantity) {
                    $this->fail('أحد أصناف الإرجاع أو كمياته غير صحيح.');
                }

                DB::table('order_return_items')->insert([
                    'return_request_id' => $returnId,
                    'collective_order_item_id' => $line->id,
                    'quantity' => $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->event($orderId, $userId, 'return_requested', $order->status, 'return_requested', [
                'return_request_id' => $returnId,
            ]);

            return DB::table('order_return_requests')->find($returnId);
        }, 3);
    }

    public function reviewReturn(int $returnId, int $reviewerId, string $decision, ?string $notes = null): object
    {
        return DB::transaction(function () use ($returnId, $reviewerId, $decision, $notes) {
            $request = DB::table('order_return_requests')->where('id', $returnId)
                ->lockForUpdate()->first();

            if (!$request || $request->status !== 'pending') {
                $this->fail('طلب الإرجاع غير موجود أو تمت مراجعته مسبقاً.');
            }

            if (!in_array($decision, ['approve', 'reject'], true)) {
                $this->fail('قرار المراجعة غير صحيح.');
            }

            $status = $decision === 'approve' ? 'approved' : 'rejected';

            DB::table('order_return_requests')->where('id', $returnId)->update([
                'status' => $status,
                'reviewed_by' => $reviewerId,
                'review_notes' => $notes,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

            $order = DB::table('collective_orders')->where('id', $request->collective_order_id)
                ->lockForUpdate()->first();

            if ($order) {
                $this->event((int) $order->id, $reviewerId, 'return_' . $status,
                    $order->status, $order->status, ['return_request_id' => $returnId]);
            }

            return DB::table('order_return_requests')->find($returnId);
        }, 3);
    }

    public function orderTimeline(int $orderId, int $userId, bool $manage = false): array
    {
        $order = DB::table('collective_orders')->where('id', $orderId)->first();

        if (!$order || (!$manage && (int) $order->user_id !== $userId)) {
            $this->fail('الطلب غير موجود أو غير مصرح بعرضه.');
        }

        return DB::table('collective_order_events')
            ->where('collective_order_id', $orderId)
            ->orderBy('created_at')
            ->get()->toArray();
    }
}

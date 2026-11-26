<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PhaseFOperationsService
{
    private function audit(
        int $actorId,
        string $event,
        string $type,
        int|string $id,
        array $details = []
    ): void {
        if (!DB::getSchemaBuilder()->hasTable('audit_logs')) {
            return;
        }

        DB::table('audit_logs')->insert([
            'actor_id' => $actorId,
            'event' => $event,
            'auditable_type' => $type,
            'auditable_id' => (string) $id,
            'old_values' => json_encode([]),
            'new_values' => json_encode($details),
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
            'request_id' => request()->attributes->get('request_id'),
            'created_at' => now(),
        ]);
    }

    public function updateProduct(
        int $productId,
        array $data,
        int $actorId
    ): object {
        return DB::transaction(function () use ($productId, $data, $actorId) {
            $product = DB::table('collective_products')
                ->where('id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    'product' => 'المنتج غير موجود.',
                ]);
            }

            $changes = [];

            foreach (['name', 'description', 'status', 'category_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $changes[$field] = $data[$field];
                }
            }

            if ($changes) {
                $changes['updated_at'] = now();

                DB::table('collective_products')
                    ->where('id', $productId)
                    ->update($changes);
            }

            $this->audit(
                $actorId,
                'product_updated',
                'collective_product',
                $productId,
                $changes
            );

            return DB::table('collective_products')
                ->where('id', $productId)
                ->first();
        }, 3);
    }

    public function reviewMemberDocument(
        int $documentId,
        int $reviewerId,
        string $decision,
        ?string $notes = null
    ): object {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'قرار المراجعة غير صحيح.',
            ]);
        }

        return DB::transaction(function () use (
            $documentId,
            $reviewerId,
            $decision,
            $notes
        ) {
            $document = DB::table('member_documents')
                ->where('id', $documentId)
                ->lockForUpdate()
                ->first();

            if (!$document) {
                throw ValidationException::withMessages([
                    'document' => 'الوثيقة غير موجودة.',
                ]);
            }

            $updates = [
                'status' => $decision,
                'updated_at' => now(),
            ];

            $columns = DB::getSchemaBuilder()
                ->getColumnListing('member_documents');

            if (in_array('reviewed_by', $columns, true)) {
                $updates['reviewed_by'] = $reviewerId;
            }

            if (in_array('reviewed_at', $columns, true)) {
                $updates['reviewed_at'] = now();
            }

            if (in_array('review_notes', $columns, true)) {
                $updates['review_notes'] = $notes;
            }

            DB::table('member_documents')
                ->where('id', $documentId)
                ->update($updates);

            $this->audit(
                $reviewerId,
                'member_document_' . $decision,
                'member_document',
                $documentId,
                ['decision' => $decision, 'notes' => $notes]
            );

            return DB::table('member_documents')
                ->where('id', $documentId)
                ->first();
        }, 3);
    }

    public function updateOrderStatus(
        int $orderId,
        string $status,
        int $actorId,
        ?string $reason = null
    ): object {
        $allowed = [
            'pending_payment',
            'paid',
            'processing',
            'shipped',
            'delivered',
            'cancelled',
        ];

        if (!in_array($status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'حالة الطلب غير مسموح بها.',
            ]);
        }

        return DB::transaction(function () use (
            $orderId,
            $status,
            $actorId,
            $reason
        ) {
            $order = DB::table('collective_orders')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                throw ValidationException::withMessages([
                    'order' => 'الطلب غير موجود.',
                ]);
            }

            if (in_array($order->status, ['cancelled', 'delivered'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن تعديل حالة هذا الطلب.',
                ]);
            }

            if ($status === 'delivered' && $order->status !== 'shipped') {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن تسليم الطلب قبل شحنه.',
                ]);
            }

            if ($status === 'shipped' && !in_array(
                $order->status,
                ['paid', 'processing'],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن شحن طلب غير مدفوع أو غير قيد التجهيز.',
                ]);
            }

            DB::table('collective_orders')
                ->where('id', $orderId)
                ->update([
                    'status' => $status,
                    'updated_at' => now(),
                ]);

            $this->audit(
                $actorId,
                'order_status_updated',
                'collective_order',
                $orderId,
                [
                    'old_status' => $order->status,
                    'new_status' => $status,
                    'reason' => $reason,
                ]
            );

            return DB::table('collective_orders')
                ->where('id', $orderId)
                ->first();
        }, 3);
    }

    public function listOrders(array $filters = [])
    {
        $query = DB::table('collective_orders')
            ->select([
                'id',
                'order_number',
                'user_id',
                'supplier_id',
                'buying_group_id',
                'quantity',
                'total',
                'currency',
                'status',
                'placed_at',
                'created_at',
            ]);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (!empty($filters['until'])) {
            $query->whereDate('created_at', '<=', $filters['until']);
        }

        return $query->orderByDesc('id')
            ->paginate(min((int) ($filters['per_page'] ?? 25), 100));
    }

    public function listGroups(array $filters = [])
    {
        $query = DB::table('buying_groups')->select('*');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id')
            ->paginate(min((int) ($filters['per_page'] ?? 25), 100));
    }

    public function listDisputes(array $filters = [])
    {
        if (!DB::getSchemaBuilder()->hasTable('order_disputes')) {
            return collect();
        }

        $query = DB::table('order_disputes');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function listDocuments(array $filters = [])
    {
        $query = DB::table('member_documents');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id')
            ->paginate(min((int) ($filters['per_page'] ?? 25), 100));
    }
}

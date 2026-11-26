<?php

namespace App\Services\Management;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PhaseFDisputeManagementService
{
    private function columns(string $table): array
    {
        if (!Schema::hasTable($table)) {
            return [];
        }

        return Schema::getColumnListing($table);
    }

    private function firstColumn(array $columns, array $names): ?string
    {
        foreach ($names as $name) {
            if (in_array($name, $columns, true)) {
                return $name;
            }
        }

        return null;
    }

    private function isManager(): bool
    {
        return Gate::allows('compliance.view')
            || Gate::allows('compliance.manage')
            || Gate::allows('orders.manage');
    }

    private function supplierProfileId(): ?int
    {
        if (!Schema::hasTable('supplier_profiles')) {
            return null;
        }

        $columns = $this->columns('supplier_profiles');

        $ownerColumn = $this->firstColumn($columns, [
            'user_id',
            'owner_id',
        ]);

        if (!$ownerColumn) {
            return null;
        }

        $profile = DB::table('supplier_profiles')
            ->where($ownerColumn, Auth::id())
            ->first();

        return $profile ? (int) $profile->id : null;
    }

    private function authorizeDispute(object $dispute): void
    {
        if ($this->isManager()) {
            return;
        }

        $orderId = $dispute->collective_order_id
            ?? $dispute->order_id
            ?? null;

        if (!$orderId || !Schema::hasTable('collective_orders')) {
            abort(403);
        }

        $order = DB::table('collective_orders')
            ->where('id', $orderId)
            ->first();

        abort_if(!$order, 403);

        if (
            isset($order->user_id) &&
            (int) $order->user_id === (int) Auth::id()
        ) {
            return;
        }

        $supplierId = $this->supplierProfileId();

        if (
            $supplierId &&
            isset($order->supplier_id) &&
            (int) $order->supplier_id === $supplierId
        ) {
            return;
        }

        abort(403, 'لا تملك صلاحية الاطلاع على هذه الشكوى.');
    }

    public function list(array $filters = []): array
    {
        if (!Schema::hasTable('order_disputes')) {
            return [];
        }

        $columns = $this->columns('order_disputes');

        $query = DB::table('order_disputes');

        $statusColumn = $this->firstColumn($columns, [
            'status',
            'state',
        ]);

        if (
            !empty($filters['status']) &&
            $statusColumn
        ) {
            $query->where($statusColumn, $filters['status']);
        }

        if (!$this->isManager()) {
            $userId = (int) Auth::id();
            $supplierId = $this->supplierProfileId();

            $orderColumn = $this->firstColumn($columns, [
                'collective_order_id',
                'order_id',
            ]);

            if (!$orderColumn || !Schema::hasTable('collective_orders')) {
                abort(403);
            }

            $orderQuery = DB::table('collective_orders')
                ->select('id');

            $orderQuery->where(function ($q) use ($userId, $supplierId) {
                $q->where('user_id', $userId);

                if ($supplierId) {
                    $q->orWhere('supplier_id', $supplierId);
                }
            });

            $query->whereIn($orderColumn, $orderQuery);
        }

        return $query
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function details(int $disputeId): array
    {
        if (!Schema::hasTable('order_disputes')) {
            throw new RuntimeException('جدول النزاعات غير موجود.');
        }

        $dispute = DB::table('order_disputes')
            ->where('id', $disputeId)
            ->first();

        abort_if(!$dispute, 404, 'الشكوى غير موجودة.');

        $this->authorizeDispute($dispute);

        $result = [
            'dispute' => (array) $dispute,
            'messages' => [],
            'evidence' => [],
            'history' => [],
        ];

        $relatedTables = [
            'dispute_messages' => 'messages',
            'dispute_evidence' => 'evidence',
            'dispute_status_history' => 'history',
        ];

        foreach ($relatedTables as $table => $key) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = $this->columns($table);

            $foreignKey = $this->firstColumn($columns, [
                'dispute_id',
                'order_dispute_id',
            ]);

            if (!$foreignKey) {
                continue;
            }

            $result[$key] = DB::table($table)
                ->where($foreignKey, $disputeId)
                ->orderBy('id')
                ->limit(500)
                ->get()
                ->map(fn ($row) => (array) $row)
                ->all();
        }

        return $result;
    }
}

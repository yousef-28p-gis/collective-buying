<?php

namespace App\Services\Management;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PhaseFDetailsService
{
    private function cols(string $table): array
    {
        if (!Schema::hasTable($table)) {
            return [];
        }

        return Schema::getColumnListing($table);
    }

    private function first(array $columns, array $names): ?string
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
        return Gate::allows('orders.view')
            || Gate::allows('orders.manage')
            || Gate::allows('compliance.view')
            || Gate::allows('compliance.manage');
    }

    private function supplierProfileId(): ?int
    {
        if (!Schema::hasTable('supplier_profiles')) {
            return null;
        }

        $columns = $this->cols('supplier_profiles');

        $ownerColumn = $this->first($columns, [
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

    private function authorizeOrder(object $order): void
    {
        if ($this->isManager()) {
            return;
        }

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

        abort(403, 'لا تملك صلاحية الاطلاع على هذا الطلب.');
    }

    public function order(int $orderId): array
    {
        if (!Schema::hasTable('collective_orders')) {
            throw new RuntimeException('جدول الطلبات غير موجود.');
        }

        $order = DB::table('collective_orders')
            ->where('id', $orderId)
            ->first();

        abort_if(!$order, 404, 'الطلب غير موجود.');

        $this->authorizeOrder($order);

        $result = [
            'order' => (array) $order,
            'items' => [],
            'shipment' => null,
            'disputes' => [],
        ];

        if (Schema::hasTable('collective_order_items')) {
            $itemColumns = $this->cols('collective_order_items');

            if (in_array('collective_order_id', $itemColumns, true)) {
                $result['items'] = DB::table('collective_order_items')
                    ->where('collective_order_id', $orderId)
                    ->get()
                    ->map(fn ($item) => (array) $item)
                    ->all();
            }
        }

        if (Schema::hasTable('order_shipments')) {
            $shipmentColumns = $this->cols('order_shipments');

            $foreignKey = $this->first($shipmentColumns, [
                'collective_order_id',
                'order_id',
            ]);

            if ($foreignKey) {
                $shipment = DB::table('order_shipments')
                    ->where($foreignKey, $orderId)
                    ->orderByDesc('id')
                    ->first();

                $result['shipment'] = $shipment
                    ? (array) $shipment
                    : null;
            }
        }

        if (Schema::hasTable('order_disputes')) {
            $disputeColumns = $this->cols('order_disputes');

            $foreignKey = $this->first($disputeColumns, [
                'collective_order_id',
                'order_id',
            ]);

            if ($foreignKey) {
                $result['disputes'] = DB::table('order_disputes')
                    ->where($foreignKey, $orderId)
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn ($dispute) => (array) $dispute)
                    ->all();
            }
        }

        return $result;
    }

    public function group(int $groupId): array
    {
        if (!Schema::hasTable('buying_groups')) {
            throw new RuntimeException('جدول مجموعات الشراء غير موجود.');
        }

        $group = DB::table('buying_groups')
            ->where('id', $groupId)
            ->first();

        abort_if(!$group, 404, 'المجموعة غير موجودة.');

        if (!$this->isManager()) {
            $userId = (int) Auth::id();
            $allowed = false;

            if (
                isset($group->user_id) &&
                (int) $group->user_id === $userId
            ) {
                $allowed = true;
            }

            if (Schema::hasTable('buying_group_members')) {
                $memberColumns = $this->cols('buying_group_members');

                $groupColumn = $this->first($memberColumns, [
                    'buying_group_id',
                    'group_id',
                ]);

                $userColumn = $this->first($memberColumns, [
                    'user_id',
                    'member_user_id',
                ]);

                if ($groupColumn && $userColumn) {
                    $allowed = $allowed || DB::table('buying_group_members')
                        ->where($groupColumn, $groupId)
                        ->where($userColumn, $userId)
                        ->exists();
                }
            }

            $supplierId = $this->supplierProfileId();

            if (
                $supplierId &&
                isset($group->supplier_id) &&
                (int) $group->supplier_id === $supplierId
            ) {
                $allowed = true;
            }

            abort_unless($allowed, 403, 'لا تملك صلاحية الاطلاع على هذه المجموعة.');
        }

        $members = [];

        if (Schema::hasTable('buying_group_members')) {
            $columns = $this->cols('buying_group_members');

            $groupColumn = $this->first($columns, [
                'buying_group_id',
                'group_id',
            ]);

            if ($groupColumn) {
                $memberQuery = DB::table('buying_group_members')
                    ->where($groupColumn, $groupId);

                // العضو يرى بيانات عضويته فقط.
                if (!$this->isManager()) {
                    $userColumn = $this->first($columns, [
                        'user_id',
                        'member_user_id',
                    ]);

                    if ($userColumn) {
                        $memberQuery->where($userColumn, Auth::id());
                    } else {
                        $memberQuery->whereRaw('1 = 0');
                    }
                }

                $members = $memberQuery
                    ->get()
                    ->map(fn ($member) => (array) $member)
                    ->all();
            }
        }

        $orders = [];

        if (Schema::hasTable('collective_orders')) {
            $columns = $this->cols('collective_orders');

            if (in_array('buying_group_id', $columns, true)) {
                $orderQuery = DB::table('collective_orders')
                    ->where('buying_group_id', $groupId);

                // لا نعرض طلبات بقية الأعضاء لعضو عادي.
                if (!$this->isManager()) {
                    $orderQuery->where(function ($q) {
                        $q->where('user_id', Auth::id());

                        $supplierId = $this->supplierProfileId();

                        if ($supplierId) {
                            $q->orWhere('supplier_id', $supplierId);
                        }
                    });
                }

                $orders = $orderQuery
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn ($order) => (array) $order)
                    ->all();
            }
        }

        return [
            'group' => (array) $group,
            'members' => $members,
            'orders' => $orders,
        ];
    }
}

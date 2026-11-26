<?php

namespace App\Services\CollectiveOrders;

use App\Models\BuyingGroup;
use App\Models\CollectiveOrder;
use App\Models\CollectiveOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CollectiveOrderGenerationService
{
    /**
     * Generate one immutable price-snapshot order per reserved member.
     *
     * This method is idempotent. The database unique constraints are
     * the final protection against duplicate orders.
     */
    public function generateForCompletedGroup(int $groupId): array
    {
        return DB::transaction(function () use ($groupId) {
            $group = BuyingGroup::query()
                ->lockForUpdate()
                ->findOrFail($groupId);

            if ($group->status !== 'completed') {
                throw new InvalidArgumentException(
                    'Orders can only be generated for completed groups.'
                );
            }

            $product = $group->product;

            if (!$product) {
                throw new InvalidArgumentException('Group product is missing.');
            }

            $supplier = $product->supplier;

            if (!$supplier) {
                throw new InvalidArgumentException('Product supplier is missing.');
            }

            $members = $group->members()
                ->where('status', 'reserved')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $actualQuantity = (int) $members->sum('quantity');

            if ($actualQuantity < (int) $group->minimum_quantity) {
                throw new InvalidArgumentException(
                    'Completed group does not satisfy its minimum quantity.'
                );
            }

            if ($actualQuantity !== (int) $group->reserved_quantity) {
                throw new InvalidArgumentException(
                    'Group reservation counter does not match member reservations.'
                );
            }

            $created = 0;
            $existing = 0;
            $orderIds = [];

            foreach ($members as $member) {
                $key = 'group:' . $group->id . ':member:' . $member->id;

                $order = CollectiveOrder::query()
                    ->where('buying_group_id', $group->id)
                    ->where('user_id', $member->user_id)
                    ->first();

                if ($order) {
                    $existing++;
                    $orderIds[] = $order->id;
                    continue;
                }

                // PostgreSQL performs exact decimal multiplication.
                $amount = DB::selectOne(
                    'SELECT CAST(? AS NUMERIC(14,4)) * CAST(? AS NUMERIC(14,0)) AS amount',
                    [
                        (string) $group->unit_price,
                        (int) $member->quantity,
                    ]
                );

                $total = (string) $amount->amount;

                $order = CollectiveOrder::create([
                    'buying_group_id' => $group->id,
                    'buying_group_member_id' => $member->id,
                    'user_id' => $member->user_id,
                    'product_id' => $product->id,
                    'supplier_id' => $supplier->id,
                    'order_number' => 'CO-' . strtoupper(Str::random(18)),
                    'idempotency_key' => $key,
                    'quantity' => $member->quantity,
                    'unit_price' => $group->unit_price,
                    'subtotal' => $total,
                    'total' => $total,
                    'currency' => $group->currency,
                    'status' => 'pending_payment',
                    'placed_at' => now(),
                    'snapshot' => [
                        'group_code' => $group->group_code,
                        'group_title' => $group->title,
                        'product_name' => $product->name,
                        'product_sku' => $product->sku,
                        'supplier_name' => $supplier->business_name,
                        'unit_price' => (string) $group->unit_price,
                        'currency' => $group->currency,
                        'quantity' => (int) $member->quantity,
                    ],
                ]);

                CollectiveOrderItem::create([
                    'collective_order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $member->quantity,
                    'unit_price' => $group->unit_price,
                    'line_total' => $total,
                    'currency' => $group->currency,
                    'product_snapshot' => [
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'unit' => $product->unit,
                        'unit_size' => $product->unit_size,
                    ],
                ]);

                $created++;
                $orderIds[] = $order->id;
            }

            return [
                'group_id' => $group->id,
                'created' => $created,
                'existing' => $existing,
                'total_orders' => count($orderIds),
                'order_ids' => $orderIds,
            ];
        }, 3);
    }
}

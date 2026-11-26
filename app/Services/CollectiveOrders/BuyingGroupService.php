<?php

namespace App\Services\CollectiveOrders;

use App\Models\BuyingGroup;
use App\Models\CollectiveProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BuyingGroupService
{
    public function create(int $creatorId, array $data): BuyingGroup
    {
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $minimum = filter_var($data['minimum_quantity'] ?? 1, FILTER_VALIDATE_INT);
        $target = filter_var($data['target_quantity'] ?? null, FILTER_VALIDATE_INT);
        $maximum = isset($data['maximum_quantity'])
            ? filter_var($data['maximum_quantity'], FILTER_VALIDATE_INT)
            : null;

        if (!$productId || !$minimum || !$target || $minimum < 1 || $target < $minimum) {
            throw new InvalidArgumentException('Invalid product or group quantity targets.');
        }

        if ($maximum !== null && (!$maximum || $maximum < $target)) {
            throw new InvalidArgumentException('Maximum quantity must be at least target quantity.');
        }

        $starts = now()->parse($data['starts_at'] ?? now());
        $ends = now()->parse($data['ends_at'] ?? '');

        if ($ends->lte($starts)) {
            throw new InvalidArgumentException('Group end must follow its start.');
        }

        if ($maximum !== null && $maximum < $minimum) {
            throw new InvalidArgumentException('Maximum quantity is below minimum quantity.');
        }

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '' || mb_strlen($title) > 200) {
            throw new InvalidArgumentException('A valid group title is required.');
        }

        return DB::transaction(function () use (
            $creatorId, $data, $productId, $minimum, $target,
            $maximum, $starts, $ends, $title
        ) {
            $product = CollectiveProduct::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            if ($product->status !== 'active') {
                throw new InvalidArgumentException('Product is not active.');
            }

            $price = $data['unit_price'] ?? null;

            if (!is_numeric($price) || (float) $price <= 0) {
                throw new InvalidArgumentException('Invalid group price.');
            }

            $currency = strtoupper(trim((string) ($data['currency'] ?? $product->currency)));

            if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                throw new InvalidArgumentException('Invalid currency code.');
            }

            if ($currency !== strtoupper($product->currency)) {
                throw new InvalidArgumentException('Group currency must match product currency.');
            }

            $productMinimum = (int) $product->minimum_order_quantity;
            $productMaximum = $product->maximum_order_quantity !== null
                ? (int) $product->maximum_order_quantity
                : null;

            if ($minimum < $productMinimum) {
                throw new InvalidArgumentException('Group minimum is below product minimum.');
            }

            if ($productMaximum !== null && $target > $productMaximum) {
                throw new InvalidArgumentException('Group target exceeds product maximum.');
            }

            if ($maximum !== null && $productMaximum !== null && $maximum > $productMaximum) {
                throw new InvalidArgumentException('Group maximum exceeds product maximum.');
            }

            return BuyingGroup::create([
                'product_id' => $product->id,
                'created_by' => $creatorId,
                'group_code' => 'GB-' . strtoupper(Str::random(16)),
                'title' => $title,
                'description' => $data['description'] ?? null,
                'unit_price' => number_format((float) $price, 4, '.', ''),
                'currency' => $currency,
                'minimum_quantity' => $minimum,
                'target_quantity' => $target,
                'maximum_quantity' => $maximum,
                'reserved_quantity' => 0,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'status' => 'open',
            ]);
        }, 3);
    }

    public function close(int $groupId, string $reason): BuyingGroup
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A closure reason is required.');
        }

        return DB::transaction(function () use ($groupId, $reason) {
            $group = BuyingGroup::query()->lockForUpdate()->findOrFail($groupId);

            if (!in_array($group->status, ['open', 'draft'], true)) {
                throw new InvalidArgumentException('Group cannot be closed from its current state.');
            }

            $group->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closure_reason' => mb_substr($reason, 0, 5000),
            ]);

            return $group->refresh();
        }, 3);
    }

    public function cancel(int $groupId, string $reason): BuyingGroup
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($groupId, $reason) {
            $group = BuyingGroup::query()->lockForUpdate()->findOrFail($groupId);

            if (!in_array($group->status, ['open', 'draft'], true)) {
                throw new InvalidArgumentException('Group cannot be cancelled from its current state.');
            }

            $group->members()
                ->where('status', 'reserved')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancellation_reason' => mb_substr($reason, 0, 5000),
                    'updated_at' => now(),
                ]);

            $group->update([
                'status' => 'cancelled',
                'reserved_quantity' => 0,
                'closed_at' => now(),
                'closure_reason' => mb_substr($reason, 0, 5000),
            ]);

            return $group->refresh();
        }, 3);
    }
}

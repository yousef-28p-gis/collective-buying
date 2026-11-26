<?php

namespace App\Services\CollectiveOrders;

use App\Models\BuyingGroup;
use App\Models\BuyingGroupMember;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BuyingGroupMembershipService
{
    public function join(int $groupId, int $userId, int $quantity): BuyingGroupMember
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        return DB::transaction(function () use ($groupId, $userId, $quantity) {
            // Locking the group serializes all membership changes for this group.
            $group = BuyingGroup::query()
                ->lockForUpdate()
                ->findOrFail($groupId);

            if ($group->status !== 'open') {
                throw new InvalidArgumentException('Group is not open.');
            }

            if (now()->lt($group->starts_at) || now()->gte($group->ends_at)) {
                throw new InvalidArgumentException('Group is outside its joining period.');
            }

            $product = $group->product;

            if (!$product || $product->status !== 'active') {
                throw new InvalidArgumentException('Group product is unavailable.');
            }

            if ($quantity < (int) $product->minimum_order_quantity) {
                throw new InvalidArgumentException('Below product minimum quantity.');
            }

            if (
                $product->maximum_order_quantity !== null &&
                $quantity > (int) $product->maximum_order_quantity
            ) {
                throw new InvalidArgumentException('Product maximum quantity exceeded.');
            }

            $newTotal = (int) $group->reserved_quantity + $quantity;

            if (
                $group->maximum_quantity !== null &&
                $newTotal > (int) $group->maximum_quantity
            ) {
                throw new InvalidArgumentException('Group maximum quantity exceeded.');
            }

            $existing = BuyingGroupMember::query()
                ->where('buying_group_id', $groupId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status === 'reserved') {
                    throw new InvalidArgumentException('Member already joined this group.');
                }

                // The unique(group,user) constraint intentionally prevents rejoining.
                // Rejoining requires a separately designed, auditable workflow.
                throw new InvalidArgumentException(
                    'Rejoining after cancellation requires a separate review.'
                );
            }

            $member = BuyingGroupMember::create([
                'buying_group_id' => $groupId,
                'user_id' => $userId,
                'quantity' => $quantity,
                'status' => 'reserved',
                'joined_at' => now(),
            ]);

            $group->reserved_quantity = $newTotal;
            $group->save();

            return $member;
        }, 3);
    }

    public function cancel(
        int $groupId,
        int $userId,
        string $reason
    ): BuyingGroupMember {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($groupId, $userId, $reason) {
            $group = BuyingGroup::query()
                ->lockForUpdate()
                ->findOrFail($groupId);

            if ($group->status !== 'open') {
                throw new InvalidArgumentException(
                    'Membership can only be cancelled in an open group.'
                );
            }

            if (now()->gte($group->ends_at)) {
                throw new InvalidArgumentException('The group joining period has ended.');
            }

            $member = BuyingGroupMember::query()
                ->where('buying_group_id', $groupId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($member->status !== 'reserved') {
                throw new InvalidArgumentException('Membership is not active.');
            }

            $actualReserved = (int) $group->members()
                ->where('status', 'reserved')
                ->sum('quantity');

            if ($actualReserved < (int) $member->quantity) {
                throw new InvalidArgumentException(
                    'Reservation totals are inconsistent; cancellation was blocked.'
                );
            }

            $member->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => mb_substr($reason, 0, 5000),
            ]);

            $group->reserved_quantity = $actualReserved - (int) $member->quantity;
            $group->save();

            return $member->refresh();
        }, 3);
    }
}

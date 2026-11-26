<?php

namespace App\Services\CollectiveOrders;

use App\Models\BuyingGroup;
use Illuminate\Support\Facades\DB;

class BuyingGroupLifecycleService
{
    public function processExpired(int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));

        $ids = BuyingGroup::query()
            ->where('status', 'open')
            ->where('ends_at', '<=', now())
            ->orderBy('ends_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $result = [
            'scanned' => $ids->count(),
            'completed' => 0,
            'insufficient' => 0,
            'skipped' => 0,
            'reconciled' => 0,
            'orders_created' => 0,
            'orders_existing' => 0,
        ];

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$result) {
                $group = BuyingGroup::query()
                    ->lockForUpdate()
                    ->find($id);

                if (
                    !$group ||
                    $group->status !== 'open' ||
                    $group->ends_at->isFuture()
                ) {
                    $result['skipped']++;
                    return;
                }

                $actualReserved = (int) $group->members()
                    ->where('status', 'reserved')
                    ->sum('quantity');

                if ($actualReserved !== (int) $group->reserved_quantity) {
                    $group->reserved_quantity = $actualReserved;
                    $result['reconciled']++;
                }

                if ($actualReserved >= (int) $group->minimum_quantity) {
                    $group->status = 'completed';
                    $group->closed_at = now();
                    $group->save();

                    $generation = app(CollectiveOrderGenerationService::class)
                        ->generateForCompletedGroup($group->id);

                    $result['completed']++;
                    $result['orders_created'] += $generation['created'];
                    $result['orders_existing'] += $generation['existing'];
                } else {
                    $group->status = 'insufficient';
                    $group->closed_at = now();
                    $group->save();

                    $result['insufficient']++;
                }
            }, 3);
        }

        return $result;
    }
}

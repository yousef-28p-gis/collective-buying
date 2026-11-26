<?php

namespace App\Services\CollectiveOrders;

use App\Models\BuyingGroup;
use Illuminate\Support\Facades\Schema;

class BuyingGroupReportService
{
    public function summary(): array
    {
        $empty = [
            'available' => false,
            'total' => 0,
            'draft' => 0,
            'open' => 0,
            'completed' => 0,
            'closed' => 0,
            'cancelled' => 0,
            'insufficient' => 0,
            'reserved_quantity' => 0,
            'target_quantity' => 0,
        ];

        if (!Schema::hasTable('buying_groups')) {
            return $empty;
        }

        $query = BuyingGroup::query();

        return [
            'available' => true,
            'total' => (clone $query)->count(),
            'draft' => (clone $query)->where('status', 'draft')->count(),
            'open' => (clone $query)->where('status', 'open')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'closed' => (clone $query)->where('status', 'closed')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
            'insufficient' => (clone $query)->where('status', 'insufficient')->count(),
            'reserved_quantity' => (int) (clone $query)->sum('reserved_quantity'),
            'target_quantity' => (int) (clone $query)->sum('target_quantity'),
        ];
    }
}

<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\Management\PhaseFDetailsService;

class PhaseFDetailsController extends Controller
{
    public function __construct(
        private PhaseFDetailsService $details
    ) {}

    public function order(int $orderId)
    {
        return response()->json([
            'success' => true,
            'data' => $this->details->order($orderId),
        ]);
    }

    public function group(int $groupId)
    {
        return response()->json([
            'success' => true,
            'data' => $this->details->group($groupId),
        ]);
    }
}

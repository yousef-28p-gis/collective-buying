<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\Management\PhaseFDisputeManagementService;
use Illuminate\Http\Request;

class PhaseFDisputeManagementController extends Controller
{
    public function __construct(
        private PhaseFDisputeManagementService $disputes
    ) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->disputes->list($filters),
        ]);
    }

    public function show(int $disputeId)
    {
        return response()->json([
            'success' => true,
            'data' => $this->disputes->details($disputeId),
        ]);
    }
}

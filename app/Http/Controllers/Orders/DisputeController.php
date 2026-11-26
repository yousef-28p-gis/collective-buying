<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Services\Orders\DisputeService;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    public function __construct(private DisputeService $service) {}

    public function open(Request $request, int $orderId)
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
        ]);

        return response()->json([
            'data' => $this->service->open(
                $orderId,
                (int) $request->user()->id,
                $data['category'],
                $data['description']
            ),
        ], 201);
    }

    public function message(Request $request, int $id)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'internal' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->service->addMessage(
                $id,
                (int) $request->user()->id,
                $data['body'],
                (bool) ($data['internal'] ?? false)
            ),
        ], 201);
    }

    public function evidence(Request $request, int $id)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        return response()->json([
            'data' => $this->service->attachEvidence(
                $id,
                (int) $request->user()->id,
                $request->file('file')
            ),
        ], 201);
    }

    public function assign(Request $request, int $id)
    {
        $data = $request->validate([
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        return response()->json([
            'data' => $this->service->assign($id, (int) $request->user()->id, $data['assignee_id']),
        ]);
    }

    public function resolve(Request $request, int $id)
    {
        $data = $request->validate([
            'resolution' => ['required', 'in:member_favor,supplier_favor,partial_resolution,no_action'],
            'notes' => ['required', 'string', 'max:3000'],
        ]);

        return response()->json([
            'data' => $this->service->resolve(
                $id,
                (int) $request->user()->id,
                $data['resolution'],
                $data['notes']
            ),
        ]);
    }

    public function timeline(Request $request, int $id)
    {
        return response()->json(['data' => $this->service->timeline($id)]);
    }

    public function overdue()
    {
        return response()->json(['data' => $this->service->overdue()]);
    }
}

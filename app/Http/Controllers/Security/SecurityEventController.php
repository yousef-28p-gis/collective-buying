<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Services\Security\SecurityEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityEventController extends Controller
{
    public function store(
        Request $request,
        SecurityEventService $events
    ): JsonResponse {
        $validated = $request->validate([
            'event' => ['required', 'string', 'max:100'],
        ]);

        $events->record(
            'client.' . $validated['event'],
            $request->user(),
            ['source' => 'authenticated_client']
        );

        return response()->json([
            'message' => 'تم تسجيل الحدث الأمني.',
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Identity\RevokeOtherSessionsService;
use App\Services\Security\SecurityEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActiveSessionsController extends Controller
{
    public function index(
        Request $request,
        RevokeOtherSessionsService $service
    ): JsonResponse {
        return response()->json([
            'sessions' => $service->list(
                $request->user(),
                $request->session()->getId()
            ),
        ]);
    }

    public function destroyOthers(
        Request $request,
        RevokeOtherSessionsService $service,
        SecurityEventService $events
    ): JsonResponse {
        $count = $service->revokeOthers(
            $request->user(),
            $request->session()->getId()
        );

        $events->record(
            'sessions.revoked',
            $request->user(),
            ['revoked_count' => $count]
        );

        return response()->json([
            'message' => 'تم إلغاء الجلسات الأخرى.',
            'revoked_count' => $count,
        ]);
    }
}

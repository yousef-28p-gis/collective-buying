<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Notifications\NotificationHealthService;
use Illuminate\Http\JsonResponse;

class NotificationHealthController extends Controller
{
    public function __invoke(
        NotificationHealthService $health
    ): JsonResponse {
        $result = $health->inspect();

        return response()->json(
            $result,
            $result['status'] === 'ok' ? 200 : 503
        );
    }
}

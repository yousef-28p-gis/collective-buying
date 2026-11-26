<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Notifications\MemberInAppNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberInAppNotificationController extends Controller
{
    public function __construct(
        private readonly MemberInAppNotificationService $notifications
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => $this->notifications->list(
                $user,
                (int) $request->query('limit', 30)
            ),
            'unread_count' => $this->notifications->unreadCount($user),
        ]);
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $success = $this->notifications->markRead(
            $request->user(),
            $id
        );

        if (!$success) {
            return response()->json([
                'message' => 'الإشعار غير موجود.',
            ], 404);
        }

        return response()->json([
            'message' => 'تم تحديث حالة الإشعار.',
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $count = $this->notifications->markAllRead($request->user());

        return response()->json([
            'message' => 'تم تحديد الإشعارات كمقروءة.',
            'updated' => $count,
        ]);
    }
}

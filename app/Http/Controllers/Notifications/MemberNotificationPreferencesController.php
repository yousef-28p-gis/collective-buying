<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifications\UpdateMemberNotificationPreferencesRequest;
use App\Services\Notifications\MemberNotificationPreferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberNotificationPreferencesController extends Controller
{
    public function __construct(
        private readonly MemberNotificationPreferences $preferences
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->preferences->get($request->user()),
        ]);
    }

    public function update(
        UpdateMemberNotificationPreferencesRequest $request
    ): JsonResponse {
        $result = $this->preferences->update(
            $request->user(),
            $request->validated()['preferences']
        );

        return response()->json([
            'message' => 'تم تحديث تفضيلات الإشعارات.',
            'data' => $result,
        ]);
    }
}

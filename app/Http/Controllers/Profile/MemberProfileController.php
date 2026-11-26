<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Identity\MemberProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberProfileController extends Controller
{
    public function __construct(
        private readonly MemberProfileService $profiles
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->profiles->show($request->user()),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $data = $this->profiles->update(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح.',
            'data' => $data,
        ]);
    }
}

<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Services\Security\SecurityEventService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePasswordService
{
    public function __construct(
        private readonly PasswordHistoryService $history,
        private readonly SecurityEventService $events,
    ) {}

    public function change(
        User $user,
        string $currentPassword,
        string $newPassword
    ): void {
        DB::transaction(function () use (
            $user,
            $currentPassword,
            $newPassword
        ) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if (!Hash::check(
                $currentPassword,
                $lockedUser->getRawOriginal('password')
            )) {
                throw ValidationException::withMessages([
                    'current_password' => 'كلمة المرور الحالية غير صحيحة.',
                ]);
            }

            if ($this->history->wasPreviouslyUsed($lockedUser, $newPassword)) {
                throw ValidationException::withMessages([
                    'password' => 'لا يمكنك استخدام كلمة مرور حالية أو سابقة.',
                ]);
            }

            $oldHash = $lockedUser->getRawOriginal('password');

            $this->history->remember($lockedUser, $oldHash);

            $lockedUser->forceFill([
                'password' => $newPassword,
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();

            $this->events->record(
                'password.changed',
                $lockedUser,
                ['method' => 'authenticated_user']
            );
        });
    }
}

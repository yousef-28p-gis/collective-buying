<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProfileChangeGuard
{
    public function ensureCanUpdate(User $actor, int $targetUserId): void
    {
        if ((int) $actor->id !== $targetUserId) {
            throw ValidationException::withMessages([
                'profile' => 'غير مسموح بتعديل ملف مستخدم آخر.',
            ]);
        }

        if ($actor->account_status !== 'active') {
            throw ValidationException::withMessages([
                'account' => 'الحساب غير نشط.',
            ]);
        }
    }
}

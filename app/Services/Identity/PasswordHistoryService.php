<?php

namespace App\Services\Identity;

use App\Models\PasswordHistory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordHistoryService
{
    public function remember(User $user, ?string $passwordHash = null): void
    {
        $hash = $passwordHash ?? $user->getRawOriginal('password');

        if (!$hash) {
            return;
        }

        PasswordHistory::create([
            'user_id' => $user->id,
            'password_hash' => $hash,
            'created_at' => now(),
        ]);

        $oldIds = PasswordHistory::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->skip(5)
            ->take(1000)
            ->pluck('id');

        if ($oldIds->isNotEmpty()) {
            PasswordHistory::whereIn('id', $oldIds)->delete();
        }
    }

    public function wasPreviouslyUsed(User $user, string $plainPassword): bool
    {
        $currentHash = $user->getRawOriginal('password');

        if ($currentHash && Hash::check($plainPassword, $currentHash)) {
            return true;
        }

        return PasswordHistory::where('user_id', $user->id)
            ->get()
            ->contains(
                fn (PasswordHistory $item) =>
                    Hash::check($plainPassword, $item->password_hash)
            );
    }
}

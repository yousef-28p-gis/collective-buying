<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MemberProfileService
{
    public function show(User $actor): array
    {
        $user = User::query()->findOrFail($actor->id);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'account_status' => $user->account_status,
            'email_verified_at' => $user->email_verified_at,
        ];
    }

    public function update(User $actor, array $data): array
    {
        return DB::transaction(function () use ($actor, $data) {
            $user = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->account_status !== 'active') {
                throw ValidationException::withMessages([
                    'account' => 'لا يمكن تعديل الملف الشخصي في حالة الحساب الحالية.',
                ]);
            }

            $changes = [];

            foreach (['name', 'phone'] as $field) {
                if (array_key_exists($field, $data)
                    && $user->{$field} !== $data[$field]) {
                    $changes[] = $field;
                    $user->{$field} = $data[$field];
                }
            }

            if ($changes !== []) {
                $user->save();

                Log::info('member_profile_updated', [
                    'actor_id' => $actor->id,
                    'changed_fields' => $changes,
                ]);
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'account_status' => $user->account_status,
            ];
        }, 3);
    }
}

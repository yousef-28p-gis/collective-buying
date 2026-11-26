<?php

namespace App\Services\Members;

use App\Models\MemberProfile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MemberProfileService
{
    private const FIELDS = [
        'full_name', 'nationality', 'birth_date',
        'city', 'address', 'postal_code', 'preferences',
    ];

    public function save(int $userId, array $data): MemberProfile
    {
        $safe = array_intersect_key($data, array_flip(self::FIELDS));

        if (isset($safe['full_name']) && mb_strlen($safe['full_name']) > 200) {
            throw new InvalidArgumentException('Name is too long.');
        }

        if (isset($safe['preferences']) && !is_array($safe['preferences'])) {
            throw new InvalidArgumentException('Preferences must be an array.');
        }

        return DB::transaction(function () use ($userId, $safe) {
            return MemberProfile::query()->updateOrCreate(
                ['user_id' => $userId],
                $safe
            );
        });
    }
}

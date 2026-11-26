<?php

namespace App\Services\Identity;

class ProfileDataSanitizer
{
    public function sanitize(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'name',
            'phone',
        ]));
    }
}

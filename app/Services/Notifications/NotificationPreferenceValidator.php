<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class NotificationPreferenceValidator
{
    public function validate(array $preferences): array
    {
        $validator = Validator::make(
            ['preferences' => $preferences],
            [
                'preferences' => ['required', 'array'],
                'preferences.*' => ['array'],
                'preferences.*.email' => ['sometimes', 'boolean'],
                'preferences.*.in_app' => ['sometimes', 'boolean'],
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated()['preferences'];
    }
}

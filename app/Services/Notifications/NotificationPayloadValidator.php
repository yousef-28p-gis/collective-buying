<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class NotificationPayloadValidator
{
    public function validate(array $payload): array
    {
        $validator = Validator::make($payload, [
            'title' => ['required', 'string', 'min:1', 'max:180'],
            'body' => ['required', 'string', 'min:1', 'max:10000'],
            'data' => ['sometimes', 'array', 'max:30'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}

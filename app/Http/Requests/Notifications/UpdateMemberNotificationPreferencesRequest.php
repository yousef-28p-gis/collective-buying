<?php

namespace App\Http\Requests\Notifications;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'preferences' => [
                'required',
                'array:order_updates,payment_updates,security_alerts,marketing',
                'min:1',
            ],

            'preferences.order_updates' => [
                'sometimes',
                'array:email,in_app',
            ],

            'preferences.payment_updates' => [
                'sometimes',
                'array:email,in_app',
            ],

            'preferences.security_alerts' => [
                'sometimes',
                'array:email,in_app',
            ],

            'preferences.marketing' => [
                'sometimes',
                'array:email,in_app',
            ],

            'preferences.*.email' => [
                'sometimes',
                'boolean',
            ],

            'preferences.*.in_app' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}

<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'min:7',
                'max:25',
                Rule::unique('users', 'phone')->ignore($this->user()->id),
            ],
        ];
    }
}

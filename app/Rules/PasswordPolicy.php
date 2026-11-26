<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordPolicy implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (!is_string($value)) {
            $fail('كلمة المرور يجب أن تكون نصاً.');
            return;
        }

        if (mb_strlen($value) < 12) {
            $fail('كلمة المرور يجب ألا تقل عن 12 حرفاً.');
            return;
        }

        if (!preg_match('/[a-z]/', $value)) {
            $fail('يجب أن تحتوي كلمة المرور على حرف صغير.');
        }

        if (!preg_match('/[A-Z]/', $value)) {
            $fail('يجب أن تحتوي كلمة المرور على حرف كبير.');
        }

        if (!preg_match('/[0-9]/', $value)) {
            $fail('يجب أن تحتوي كلمة المرور على رقم.');
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $value)) {
            $fail('يجب أن تحتوي كلمة المرور على رمز خاص.');
        }
    }
}

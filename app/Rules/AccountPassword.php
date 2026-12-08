<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AccountPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)
            || mb_strlen($value) < 8
            || !preg_match('/\p{Lu}/u', $value)
            || !preg_match('/\p{Ll}/u', $value)
            || !preg_match('/\p{Nd}/u', $value)
            || !preg_match('/[\p{P}\p{S}]/u', $value)) {
            $fail('La contraseña debe tener al menos 8 caracteres e incluir una mayúscula, una minúscula, un número y un carácter especial.');
        }
    }
}

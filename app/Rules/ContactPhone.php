<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ContactPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!preg_match('/\A\+?(?:[0-9]+|\([0-9]+\))(?:[ -]+(?:[0-9]+|\([0-9]+\)))*\z/', $value)
            || !preg_match('/\A[0-9]{7,15}\z/', str_replace(['+', ' ', '-', '(', ')'], '', $value))) {
            $fail('El teléfono debe tener de 7 a 15 dígitos. Puedes usar un + inicial, espacios, guiones y paréntesis.');
        }
    }
}

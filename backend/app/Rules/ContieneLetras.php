<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validación estructural: el correo se forma con la inicial del nombre y el
 * apellido, así que ambos deben contener al menos una letra.
 */
class ContieneLetras implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/\p{L}/u', $value)) {
            $fail('El campo :attribute debe contener al menos una letra.');
        }
    }
}

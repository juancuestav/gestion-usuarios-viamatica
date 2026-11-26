<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regla del enunciado: entre 8 y 20 caracteres alfanuméricos, al menos una
 * mayúscula y un número.
 */
class NombreUsuarioValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[A-Za-z0-9]{8,20}$/', $value)) {
            $fail('El usuario debe tener entre 8 y 20 caracteres, solo letras y números.');

            return;
        }

        if (! preg_match('/[A-Z]/', $value)) {
            $fail('El usuario debe tener al menos una letra mayúscula.');
        }

        if (! preg_match('/[0-9]/', $value)) {
            $fail('El usuario debe tener al menos un número.');
        }
    }
}

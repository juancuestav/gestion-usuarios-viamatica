<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regla del enunciado: mínimo 8 caracteres, al menos una mayúscula y un signo,
 * sin espacios. "Signo" es cualquier carácter que no sea letra, número ni espacio.
 */
class PasswordSegura implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('La contraseña no es válida.');

            return;
        }

        if (mb_strlen($value) < 8) {
            $fail('La contraseña debe tener al menos 8 caracteres.');
        }

        if (! preg_match('/\p{Lu}/u', $value)) {
            $fail('La contraseña debe tener al menos una letra mayúscula.');
        }

        if (! preg_match('/[^\p{L}\p{N}\s]/u', $value)) {
            $fail('La contraseña debe tener al menos un signo, por ejemplo # $ % & *.');
        }

        if (preg_match('/\s/u', $value)) {
            $fail('La contraseña no debe contener espacios.');
        }
    }
}

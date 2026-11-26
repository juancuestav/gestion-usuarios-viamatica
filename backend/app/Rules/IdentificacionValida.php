<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regla del enunciado: 10 dígitos, sin cuatro dígitos iguales consecutivos.
 * No se valida el dígito verificador: el ejemplo del enunciado (1203574901) no lo cumple.
 */
class IdentificacionValida implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{10}$/', $value)) {
            $fail('La identificación debe tener exactamente 10 dígitos.');

            return;
        }

        if (preg_match('/([0-9])\1{3}/', $value)) {
            $fail('La identificación no puede tener cuatro dígitos iguales consecutivos.');
        }
    }
}

<?php

namespace App\Rules;

use App\Models\Persona;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Una persona solo puede tener una cuenta: la identificación es única para
 * siempre, incluidas las cuentas eliminadas.
 */
class IdentificacionDisponible implements ValidationRule
{
    public function __construct(private readonly ?int $ignorarIdPersona = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existe = Persona::withTrashed()
            ->where('identificacion', (string) $value)
            ->when($this->ignorarIdPersona, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($existe) {
            $fail('La identificación ya está registrada.');
        }
    }
}

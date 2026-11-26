<?php

namespace App\Rules;

use App\Models\Usuario;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Único sin distinguir mayúsculas e incluyendo cuentas eliminadas: un nombre de
 * usuario no se reutiliza. El índice único de la base respalda esta regla.
 */
class UsuarioDisponible implements ValidationRule
{
    public function __construct(private readonly ?int $ignorarIdUsuario = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existe = Usuario::withTrashed()
            ->whereRaw('lower(user_name) = ?', [mb_strtolower((string) $value)])
            ->when($this->ignorarIdUsuario, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($existe) {
            $fail('El usuario ya está registrado.');
        }
    }
}

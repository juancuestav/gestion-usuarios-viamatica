<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Al ingresar solo se exige que los campos estén presentes: las reglas de
 * complejidad se aplican al definir una contraseña, no al usarla.
 */
class IniciarSesionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'identificador' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
            'forzar' => ['sometimes', 'boolean'],
        ];
    }
}

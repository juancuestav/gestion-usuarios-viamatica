<?php

namespace App\Http\Requests\Usuarios;

use App\Enums\EstadoUsuario;
use App\Enums\NombreRol;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Usuario::class);
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(EstadoUsuario::class)],
            'rol' => ['nullable', Rule::enum(NombreRol::class)],
            // Lista blanca: el valor termina en un ORDER BY
            'orden' => ['nullable', Rule::in(['nombres', 'apellidos', 'identificacion', 'user_name', 'mail', 'status', 'created_at'])],
            'direccion' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'por_pagina' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

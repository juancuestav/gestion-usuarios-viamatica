<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Usuario;
use App\Rules\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

class CrearUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Usuario::class);
    }

    public function rules(): array
    {
        return ReglasUsuario::creacion();
    }
}

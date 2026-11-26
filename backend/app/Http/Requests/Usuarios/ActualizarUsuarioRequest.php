<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Usuario;
use App\Rules\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Los campos que puede cambiar quien edita se definen por lista blanca: lo que no
 * está aquí (correo, estado, rol, contador de intentos) se ignora.
 */
class ActualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->usuario());
    }

    public function rules(): array
    {
        $usuario = $this->usuario();

        return [
            'nombres' => ['sometimes', 'required', ...ReglasUsuario::nombres()],
            'apellidos' => ['sometimes', 'required', ...ReglasUsuario::apellidos()],
            'fecha_nacimiento' => ['sometimes', 'required', ...ReglasUsuario::fechaNacimiento()],
            'identificacion' => ['sometimes', 'required', ...ReglasUsuario::identificacion($usuario->id_persona)],
            'user_name' => ['sometimes', 'required', ...ReglasUsuario::userName($usuario->id_usuario)],
            'password' => ['sometimes', 'required', ...ReglasUsuario::password(), 'confirmed'],
        ];
    }

    public function usuario(): Usuario
    {
        return $this->route('usuario');
    }
}

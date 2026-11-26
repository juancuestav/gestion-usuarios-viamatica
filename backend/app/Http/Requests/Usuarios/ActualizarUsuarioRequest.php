<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Usuario;
use App\Rules\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Los campos editables se definen por lista blanca según quién edita. Lo que no
 * está en la lista (correo, estado, rol, contador de intentos) se ignora.
 *
 * - Sobre su propia cuenta (cualquier rol): datos personales y contraseña. Para
 *   cambiar la contraseña se exige la actual.
 * - Un administrador sobre un usuario común: además, identificación y usuario.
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

        $reglas = [
            'nombres' => ['sometimes', 'required', ...ReglasUsuario::nombres()],
            'apellidos' => ['sometimes', 'required', ...ReglasUsuario::apellidos()],
            'fecha_nacimiento' => ['sometimes', 'required', ...ReglasUsuario::fechaNacimiento()],
            'password' => ['sometimes', 'required', ...ReglasUsuario::password(), 'confirmed'],
        ];

        if ($this->editaSuPropiaCuenta()) {
            // Control de seguridad: quien encuentre una sesión abierta no puede cambiar la contraseña
            $reglas['password_actual'] = ['required_with:password', 'string', 'current_password:api'];

            return $reglas;
        }

        return $reglas + [
            'identificacion' => ['sometimes', 'required', ...ReglasUsuario::identificacion($usuario->id_persona)],
            'user_name' => ['sometimes', 'required', ...ReglasUsuario::userName($usuario->id_usuario)],
        ];
    }

    public function usuario(): Usuario
    {
        return $this->route('usuario');
    }

    public function editaSuPropiaCuenta(): bool
    {
        return $this->user()->is($this->usuario());
    }

    /**
     * Datos a aplicar: la contraseña actual solo sirve para autorizar el cambio.
     */
    public function datos(): array
    {
        return collect($this->validated())->except('password_actual')->all();
    }
}

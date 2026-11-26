<?php

namespace Tests\Concerns;

use App\Models\Usuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Testing\TestResponse;

trait IniciaSesion
{
    protected function iniciarSesion(
        Usuario $usuario,
        string $password = UsuarioFactory::PASSWORD,
        bool $forzar = false,
    ): TestResponse {
        return $this->postJson('/api/v1/auth/login', [
            'identificador' => $usuario->user_name,
            'password' => $password,
            'forzar' => $forzar,
        ]);
    }

    protected function tokenDe(Usuario $usuario): string
    {
        return $this->iniciarSesion($usuario)->assertOk()->json('data.token');
    }

    /**
     * Inicia sesión y deja el token como Bearer para las siguientes solicitudes.
     */
    protected function comoUsuario(Usuario $usuario): static
    {
        return $this->withToken($this->tokenDe($usuario));
    }
}

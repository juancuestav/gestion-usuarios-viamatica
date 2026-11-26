<?php

namespace Database\Factories;

use App\Enums\EstadoUsuario;
use App\Enums\NombreRol;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    public const PASSWORD = 'Usuario#2026';

    private static ?string $hash = null;

    public function definition(): array
    {
        return [
            'id_persona' => Persona::factory(),
            'user_name' => fake()->unique()->bothify('Usuario#####'),
            'password' => self::$hash ??= Hash::make(self::PASSWORD),
            'mail' => fake()->unique()->bothify('usuario#######').'@mail.com',
            'session_active' => false,
            'status' => EstadoUsuario::Activo,
            'intentos_fallidos' => 0,
        ];
    }

    public function administrador(): static
    {
        return $this->conRol(NombreRol::Administrador);
    }

    public function comun(): static
    {
        return $this->conRol(NombreRol::Usuario);
    }

    public function bloqueado(): static
    {
        return $this->state([
            'status' => EstadoUsuario::Bloqueado,
            'intentos_fallidos' => 3,
        ]);
    }

    private function conRol(NombreRol $rol): static
    {
        return $this->afterCreating(function (Usuario $usuario) use ($rol) {
            $usuario->roles()->attach(Rol::firstOrCreate(['rol_name' => $rol->value]));
        });
    }
}

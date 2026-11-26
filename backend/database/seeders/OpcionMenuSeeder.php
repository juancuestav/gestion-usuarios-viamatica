<?php

namespace Database\Seeders;

use App\Enums\NombreRol;
use App\Models\Rol;
use App\Models\RolOpcion;
use Illuminate\Database\Seeder;

/**
 * Catálogo del menú y qué rol ve cada opción. Idempotente: se puede ejecutar
 * varias veces sin duplicar opciones ni asignaciones.
 *
 * "icono" es el nombre de un ícono de Lucide; el frontend lo traduce al componente.
 */
class OpcionMenuSeeder extends Seeder
{
    private const OPCIONES = [
        ['ruta' => '/inicio', 'nombre_opcion' => 'Inicio', 'icono' => 'house', 'orden' => 10, 'roles' => [NombreRol::Administrador, NombreRol::Usuario]],
        ['ruta' => '/dashboard', 'nombre_opcion' => 'Dashboard', 'icono' => 'layout-dashboard', 'orden' => 20, 'roles' => [NombreRol::Administrador]],
        ['ruta' => '/usuarios', 'nombre_opcion' => 'Usuarios', 'icono' => 'users', 'orden' => 30, 'roles' => [NombreRol::Administrador]],
        ['ruta' => '/carga-masiva', 'nombre_opcion' => 'Carga masiva', 'icono' => 'upload', 'orden' => 40, 'roles' => [NombreRol::Administrador]],
        ['ruta' => '/mis-datos', 'nombre_opcion' => 'Mis datos', 'icono' => 'user-round', 'orden' => 50, 'roles' => [NombreRol::Usuario]],
    ];

    public function run(): void
    {
        $roles = Rol::query()->pluck('id_rol', 'rol_name');

        foreach (self::OPCIONES as $datos) {
            $opcion = RolOpcion::updateOrCreate(
                ['ruta' => $datos['ruta']],
                ['nombre_opcion' => $datos['nombre_opcion'], 'icono' => $datos['icono'], 'orden' => $datos['orden']],
            );

            $opcion->roles()->sync(array_map(fn (NombreRol $rol) => $roles[$rol->value], $datos['roles']));
        }
    }
}

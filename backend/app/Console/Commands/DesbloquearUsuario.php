<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Services\BloqueoCuentaService;
use Illuminate\Console\Command;

/**
 * Un administrador no puede modificar a otro administrador desde la API, así que
 * un administrador bloqueado se recupera desde el servidor con este comando.
 */
class DesbloquearUsuario extends Command
{
    protected $signature = 'usuarios:desbloquear {usuario : Nombre de usuario o correo}';

    protected $description = 'Desbloquea una cuenta bloqueada por intentos fallidos (incluidas las de administradores)';

    public function handle(BloqueoCuentaService $bloqueos): int
    {
        $identificador = mb_strtolower(trim($this->argument('usuario')));

        $usuario = Usuario::query()
            ->where('mail', $identificador)
            ->orWhereRaw('lower(user_name) = ?', [$identificador])
            ->first();

        if ($usuario === null) {
            $this->error('No existe un usuario con ese nombre o correo.');

            return self::FAILURE;
        }

        if (! $bloqueos->desbloquear($usuario, null, 'consola')) {
            $this->warn("La cuenta {$usuario->user_name} no está bloqueada.");

            return self::SUCCESS;
        }

        $this->info("Cuenta {$usuario->user_name} desbloqueada.");

        return self::SUCCESS;
    }
}

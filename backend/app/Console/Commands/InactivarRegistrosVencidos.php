<?php

namespace App\Console\Commands;

use App\Enums\EstadoUsuario;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use Illuminate\Console\Command;

/**
 * Pasa a INACTIVO las cuentas PENDIENTES que ya no tienen un enlace vigente: el
 * usuario no completó su registro dentro de la vigencia del enlace. Se programa
 * cada minuto.
 */
class InactivarRegistrosVencidos extends Command
{
    protected $signature = 'usuarios:inactivar-pendientes';

    protected $description = 'Marca como inactivas las cuentas pendientes cuyo enlace de registro venció sin usarse';

    public function handle(): int
    {
        $ahora = now();

        $inactivadas = Usuario::query()
            ->where('status', EstadoUsuario::Pendiente->value)
            ->whereNotExists(fn ($vigentes) => $vigentes
                ->from((new TokenRecuperacion)->getTable())
                ->whereColumn('tokens_recuperacion.id_usuario', 'usuarios.id_usuario')
                ->whereNull('usado_en')
                ->where('expira_en', '>', $ahora))
            ->update(['status' => EstadoUsuario::Inactivo->value, 'updated_at' => $ahora]);

        $this->info("Cuentas marcadas como inactivas: {$inactivadas}.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\SesionService;
use Illuminate\Console\Command;

/**
 * La validez de una sesión no depende de este comando (se decide con fecha_cierre
 * en cada solicitud). Solo mantiene al día el motivo de cierre y el indicador
 * session_active para los reportes. Se programa cada minuto.
 */
class SincronizarSesiones extends Command
{
    protected $signature = 'sesiones:sincronizar';

    protected $description = 'Marca como expiradas las sesiones vencidas por tiempo y actualiza el indicador de sesión activa';

    public function handle(SesionService $sesiones): int
    {
        $resultado = $sesiones->sincronizarExpiradas(now());

        $this->info("Sesiones marcadas como expiradas: {$resultado['sesiones']}. Usuarios sin sesión activa: {$resultado['usuarios']}.");

        return self::SUCCESS;
    }
}

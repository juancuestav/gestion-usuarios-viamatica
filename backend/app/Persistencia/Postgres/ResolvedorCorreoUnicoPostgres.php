<?php

namespace App\Persistencia\Postgres;

use App\Persistencia\ResolvedorCorreoUnico;
use Illuminate\Support\Facades\DB;

/**
 * Usa la función fn_generar_correo_unico (PL/pgSQL), que serializa las altas con
 * la misma base mediante un advisory lock transaccional.
 */
class ResolvedorCorreoUnicoPostgres implements ResolvedorCorreoUnico
{
    public function resolver(string $base, string $dominio): string
    {
        return DB::selectOne('SELECT fn_generar_correo_unico(?, ?) AS correo', [$base, $dominio])->correo;
    }
}

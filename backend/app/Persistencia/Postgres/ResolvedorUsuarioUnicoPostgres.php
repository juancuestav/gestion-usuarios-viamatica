<?php

namespace App\Persistencia\Postgres;

use App\Persistencia\ResolvedorUsuarioUnico;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Serializa las altas con la misma base mediante un advisory lock transaccional,
 * como fn_generar_correo_unico: la siguiente alta con la misma base espera a que
 * la anterior confirme su INSERT y ya ve el número asignado.
 */
class ResolvedorUsuarioUnicoPostgres implements ResolvedorUsuarioUnico
{
    public function ultimoNumero(string $base): int
    {
        $base = strtolower($base);

        // La base se interpola en una expresión regular: solo se aceptan letras
        if (! preg_match('/^[a-z]+$/', $base)) {
            throw new InvalidArgumentException("Base de usuario inválida: {$base}");
        }

        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['usuario:'.$base]);

        // Sin distinguir mayúsculas e incluyendo los usuarios eliminados lógicamente,
        // igual que el índice único: un nombre de usuario nunca se reutiliza
        return (int) DB::selectOne(
            "SELECT coalesce(max(substring(user_name FROM '[0-9]+$')::bigint), 0) AS ultimo
               FROM usuarios
              WHERE lower(user_name) ~ ?",
            ['^'.$base.'[0-9]+$'],
        )->ultimo;
    }
}

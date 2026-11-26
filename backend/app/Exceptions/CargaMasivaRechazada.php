<?php

namespace App\Exceptions;

/**
 * El archivo completo no se puede procesar (faltan columnas, está vacío o supera
 * el máximo de filas). Se rechaza antes de crear cualquier usuario.
 */
class CargaMasivaRechazada extends ExcepcionDeNegocio
{
    public function status(): int
    {
        return 422;
    }

    public function codigo(): string
    {
        return 'ARCHIVO_NO_VALIDO';
    }
}

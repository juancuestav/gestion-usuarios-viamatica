<?php

namespace App\Persistencia;

/**
 * Busca el número más alto usado después de una base de nombre de usuario,
 * garantizando la unicidad ante solicitudes concurrentes. Depende del motor de
 * base de datos.
 */
interface ResolvedorUsuarioUnico
{
    /**
     * Debe llamarse dentro de la transacción que inserta el usuario. Devuelve 0 si
     * ningún usuario usa la base.
     */
    public function ultimoNumero(string $base): int;
}

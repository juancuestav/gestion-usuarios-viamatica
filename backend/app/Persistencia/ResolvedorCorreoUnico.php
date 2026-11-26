<?php

namespace App\Persistencia;

/**
 * Asigna un correo libre a partir de una base, garantizando la unicidad ante
 * solicitudes concurrentes. Depende del motor de base de datos.
 */
interface ResolvedorCorreoUnico
{
    /**
     * Debe llamarse dentro de la transacción que inserta el usuario.
     */
    public function resolver(string $base, string $dominio): string;
}

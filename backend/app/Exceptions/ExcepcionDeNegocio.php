<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error esperado de una regla de negocio. El mensaje se muestra tal cual al
 * usuario, por eso nunca debe incluir datos sensibles.
 */
abstract class ExcepcionDeNegocio extends RuntimeException
{
    abstract public function status(): int;

    abstract public function codigo(): string;

    /**
     * Información adicional para el cliente (por ejemplo, datos de la sesión en conflicto).
     */
    public function datos(): ?array
    {
        return null;
    }
}

<?php

namespace App\Exceptions;

/**
 * La acción solicitada no corresponde al estado actual del recurso
 * (por ejemplo, desbloquear una cuenta que no está bloqueada).
 */
class OperacionNoAplicable extends ExcepcionDeNegocio
{
    public function status(): int
    {
        return 409;
    }

    public function codigo(): string
    {
        return 'NO_APLICA';
    }
}

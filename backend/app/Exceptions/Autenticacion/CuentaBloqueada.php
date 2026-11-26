<?php

namespace App\Exceptions\Autenticacion;

use App\Exceptions\ExcepcionDeNegocio;

/**
 * Solo se informa a quien ingresó la contraseña correcta: para cualquier otro la
 * respuesta es la misma que la de credenciales inválidas.
 */
class CuentaBloqueada extends ExcepcionDeNegocio
{
    public function __construct()
    {
        parent::__construct('Su cuenta está bloqueada por intentos fallidos. Comuníquese con un administrador.');
    }

    public function status(): int
    {
        return 423;
    }

    public function codigo(): string
    {
        return 'CUENTA_BLOQUEADA';
    }
}

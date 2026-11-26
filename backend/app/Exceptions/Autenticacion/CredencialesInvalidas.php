<?php

namespace App\Exceptions\Autenticacion;

use App\Exceptions\ExcepcionDeNegocio;

/**
 * Misma respuesta para usuario inexistente y contraseña incorrecta: no revela
 * si la cuenta existe.
 */
class CredencialesInvalidas extends ExcepcionDeNegocio
{
    public function __construct()
    {
        parent::__construct('Usuario, correo o contraseña incorrectos.');
    }

    public function status(): int
    {
        return 401;
    }

    public function codigo(): string
    {
        return 'CREDENCIALES_INVALIDAS';
    }
}

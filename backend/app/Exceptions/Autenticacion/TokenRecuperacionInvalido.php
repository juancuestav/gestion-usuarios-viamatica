<?php

namespace App\Exceptions\Autenticacion;

use App\Exceptions\ExcepcionDeNegocio;

class TokenRecuperacionInvalido extends ExcepcionDeNegocio
{
    public function __construct()
    {
        parent::__construct('El enlace de recuperación no es válido o ya venció. Solicite uno nuevo.');
    }

    public function status(): int
    {
        return 422;
    }

    public function codigo(): string
    {
        return 'TOKEN_INVALIDO';
    }
}

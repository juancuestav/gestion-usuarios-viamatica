<?php

namespace App\Enums;

enum ResultadoIntento: string
{
    case Exitoso = 'EXITOSO';
    case CredencialesInvalidas = 'CREDENCIALES_INVALIDAS';
    case CuentaBloqueada = 'CUENTA_BLOQUEADA';
    case SesionActiva = 'SESION_ACTIVA';
}

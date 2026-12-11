<?php

namespace App\Enums;

enum EstadoUsuario: string
{
    case Activo = 'ACTIVO';
    case Bloqueado = 'BLOQUEADO';
    // Creada, a la espera de que el usuario defina su contraseña con el enlace de registro
    case Pendiente = 'PENDIENTE';
    // El enlace de registro venció sin usarse; se reactiva generando un enlace nuevo
    case Inactivo = 'INACTIVO';
}

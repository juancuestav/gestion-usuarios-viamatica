<?php

namespace App\Enums;

enum AccionAuditoria: string
{
    case UsuarioCreado = 'USUARIO_CREADO';
    case UsuarioActualizado = 'USUARIO_ACTUALIZADO';
    case UsuarioEliminado = 'USUARIO_ELIMINADO';
    case CuentaBloqueada = 'CUENTA_BLOQUEADA';
    case CuentaDesbloqueada = 'CUENTA_DESBLOQUEADA';
    case SesionRevocada = 'SESION_REVOCADA';
    case ContrasenaRestablecida = 'CONTRASENA_RESTABLECIDA';
    case ContrasenaCambiada = 'CONTRASENA_CAMBIADA';
    case CargaMasivaProcesada = 'CARGA_MASIVA_PROCESADA';
}

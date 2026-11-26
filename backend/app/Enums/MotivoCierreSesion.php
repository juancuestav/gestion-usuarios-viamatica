<?php

namespace App\Enums;

enum MotivoCierreSesion: string
{
    case Logout = 'LOGOUT';
    case Expirada = 'EXPIRADA';
    case Revocada = 'REVOCADA';
    case Reemplazada = 'REEMPLAZADA';

    /**
     * Código y mensaje del 401 que recibe quien presenta el token de una sesión cerrada.
     *
     * @return array{codigo: string, mensaje: string}
     */
    public function errorAutenticacion(): array
    {
        return match ($this) {
            self::Logout => [
                'codigo' => 'NO_AUTENTICADO',
                'mensaje' => 'Debe iniciar sesión para continuar.',
            ],
            self::Expirada => [
                'codigo' => 'SESION_EXPIRADA',
                'mensaje' => 'Su sesión expiró. Ingrese nuevamente.',
            ],
            self::Revocada => [
                'codigo' => 'SESION_REVOCADA',
                'mensaje' => 'Su sesión fue cerrada por un cambio en su cuenta o por un administrador. Ingrese nuevamente.',
            ],
            self::Reemplazada => [
                'codigo' => 'SESION_REEMPLAZADA',
                'mensaje' => 'Su sesión se cerró porque se inició sesión desde otro navegador o dispositivo.',
            ],
        };
    }
}

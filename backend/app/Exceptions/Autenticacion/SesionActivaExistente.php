<?php

namespace App\Exceptions\Autenticacion;

use App\Exceptions\ExcepcionDeNegocio;
use App\Models\Sesion;

/**
 * Solo se lanza después de validar la contraseña, así que no revela a un
 * tercero que la cuenta existe.
 */
class SesionActivaExistente extends ExcepcionDeNegocio
{
    public function __construct(private readonly Sesion $sesion)
    {
        parent::__construct('Ya existe una sesión activa para esta cuenta. Puede cerrarla e ingresar desde aquí.');
    }

    public function status(): int
    {
        return 409;
    }

    public function codigo(): string
    {
        return 'SESION_ACTIVA';
    }

    public function datos(): array
    {
        return [
            'sesion' => [
                'fecha_ingreso' => $this->sesion->fecha_ingreso->toIso8601String(),
                'ip' => $this->sesion->ip,
            ],
        ];
    }
}

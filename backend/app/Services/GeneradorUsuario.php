<?php

namespace App\Services;

use App\Persistencia\ResolvedorUsuarioUnico;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Usuario = inicial del primer nombre + primer apellido + número consecutivo de
 * al menos dos dígitos. Ejemplo: Juan Alberto Piguave Loor -> JPiguave01; el
 * siguiente con la misma base recibe JPiguave02.
 *
 * Cumple la regla del enunciado (8 a 20 letras o números, con al menos una
 * mayúscula y un número): la base se recorta a 16 caracteres para dejar lugar al
 * número y, si queda corta, el número se completa con ceros (Ana Li -> ALi00001).
 */
class GeneradorUsuario
{
    private const LONGITUD_MINIMA = 8;

    private const LONGITUD_MAXIMA_BASE = 16;

    public function __construct(private readonly ResolvedorUsuarioUnico $resolvedor) {}

    /**
     * Debe llamarse dentro de la transacción que inserta el usuario: el bloqueo que
     * garantiza la unicidad dura hasta que esa transacción termina.
     */
    public function generar(string $nombres, string $apellidos): string
    {
        $base = self::base($nombres, $apellidos)
            ?? throw new InvalidArgumentException('Los nombres y apellidos no permiten formar el usuario.');

        $numero = (string) ($this->resolvedor->ultimoNumero($base) + 1);
        $digitos = max(2, self::LONGITUD_MINIMA - strlen($base));

        return $base.str_pad($numero, $digitos, '0', STR_PAD_LEFT);
    }

    /**
     * Inicial del primer nombre y primer apellido, en ASCII y con mayúscula inicial
     * en cada parte, o null si el primer nombre o el primer apellido no tienen letras.
     */
    public static function base(string $nombres, string $apellidos): ?string
    {
        $nombres = GeneradorCorreo::palabras($nombres);
        $apellidos = GeneradorCorreo::apellidos($apellidos);

        if ($nombres === [] || $apellidos === []) {
            return null;
        }

        return substr(Str::upper($nombres[0][0]).Str::ucfirst($apellidos[0]), 0, self::LONGITUD_MAXIMA_BASE);
    }
}

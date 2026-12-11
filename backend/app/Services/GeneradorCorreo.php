<?php

namespace App\Services;

use App\Persistencia\ResolvedorCorreoUnico;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Correo = inicial del primer nombre + primer apellido + inicial del segundo apellido.
 * Ejemplo del enunciado: Juan Alberto Piguave Loor -> jpiguavel@mail.com.
 */
class GeneradorCorreo
{
    /**
     * Partículas de apellidos compuestos: se unen a la palabra siguiente
     * ("De la Torre" -> "delatorre").
     */
    private const PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'san', 'santa', 'da', 'das', 'do', 'dos', 'van', 'von'];

    /**
     * Conectores entre el primer y el segundo apellido ("Pérez y López"): se ignoran.
     */
    private const CONECTORES = ['y', 'e'];

    public function __construct(private readonly ResolvedorCorreoUnico $resolvedor) {}

    /**
     * Debe llamarse dentro de la transacción que inserta el usuario: el bloqueo que
     * garantiza la unicidad dura hasta que esa transacción termina.
     */
    public function generar(string $nombres, string $apellidos): string
    {
        $base = self::base($nombres, $apellidos)
            ?? throw new InvalidArgumentException('Los nombres y apellidos no permiten formar el correo.');

        return $this->resolvedor->resolver($base, config('seguridad.correo.dominio'));
    }

    /**
     * Parte local del correo, en ASCII y minúsculas, o null si el primer nombre o el
     * primer apellido no tienen letras.
     */
    public static function base(string $nombres, string $apellidos): ?string
    {
        $nombres = self::palabras($nombres);
        $apellidos = self::apellidos($apellidos);

        if ($nombres === [] || $apellidos === []) {
            return null;
        }

        return $nombres[0][0].$apellidos[0].(isset($apellidos[1]) ? $apellidos[1][0] : '');
    }

    /**
     * Apellidos normalizados, con las partículas unidas y sin conectores. También
     * los usa GeneradorUsuario.
     *
     * @return list<string>
     */
    public static function apellidos(string $texto): array
    {
        $apellidos = [];
        $particulas = '';

        foreach (self::palabras($texto) as $palabra) {
            if (in_array($palabra, self::CONECTORES, true)) {
                continue;
            }

            if (in_array($palabra, self::PARTICULAS, true)) {
                $particulas .= $palabra;

                continue;
            }

            $apellidos[] = $particulas.$palabra;
            $particulas = '';
        }

        if ($particulas !== '') {
            $apellidos[] = $particulas;
        }

        return $apellidos;
    }

    /**
     * Palabras en ASCII y minúsculas, sin tildes, ñ, apóstrofos, guiones ni números.
     *
     * @return list<string>
     */
    public static function palabras(string $texto): array
    {
        $palabras = preg_split('/\s+/', Str::lower(Str::ascii($texto)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            array_map(fn (string $palabra) => preg_replace('/[^a-z]/', '', $palabra), $palabras),
            fn (string $palabra) => $palabra !== '',
        ));
    }
}

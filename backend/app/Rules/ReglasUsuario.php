<?php

namespace App\Rules;

/**
 * Reglas de un usuario en un solo lugar: las usan los formularios de la API y la
 * carga masiva, así ambos caminos validan exactamente lo mismo.
 *
 * Solo se incluyen las reglas del enunciado y las estructurales necesarias para
 * no violar la base de datos (obligatorios, longitudes de columna, fecha válida).
 */
class ReglasUsuario
{
    public static function nombres(): array
    {
        return ['string', 'max:60', new ContieneLetras];
    }

    public static function apellidos(): array
    {
        return ['string', 'max:60', new ContieneLetras];
    }

    public static function fechaNacimiento(): array
    {
        return ['date_format:Y-m-d'];
    }

    public static function identificacion(?int $ignorarIdPersona = null): array
    {
        return ['string', new IdentificacionValida, new IdentificacionDisponible($ignorarIdPersona)];
    }

    public static function userName(?int $ignorarIdUsuario = null): array
    {
        return ['string', new NombreUsuarioValido, new UsuarioDisponible($ignorarIdUsuario)];
    }

    public static function password(): array
    {
        return ['string', new PasswordSegura];
    }

    /**
     * Alta completa (persona y cuenta). El usuario y el correo no se reciben: se
     * generan al crear la cuenta. La contraseña la define el usuario con el enlace
     * de registro.
     */
    public static function creacion(): array
    {
        return [
            'nombres' => ['required', ...self::nombres()],
            'apellidos' => ['required', ...self::apellidos()],
            'identificacion' => ['required', ...self::identificacion()],
            'fecha_nacimiento' => ['required', ...self::fechaNacimiento()],
        ];
    }
}

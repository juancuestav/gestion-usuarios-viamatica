<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sesiones
    |--------------------------------------------------------------------------
    |
    | Una sesión expira tras "minutos_inactividad" sin actividad y, como máximo,
    | "horas_maximas" después del ingreso. El token viaja en una cookie HttpOnly
    | para el frontend y como Bearer para otros clientes.
    |
    */

    'sesion' => [
        'minutos_inactividad' => (int) env('SESION_MINUTOS_INACTIVIDAD', 30),
        'horas_maximas' => (int) env('SESION_HORAS_MAXIMAS', 8),
        'cookie' => env('SESION_COOKIE', 'sesion'),
        'cookie_segura' => env('SESION_COOKIE_SEGURA', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Inicio de sesión
    |--------------------------------------------------------------------------
    */

    'login' => [
        // Intentos fallidos consecutivos que bloquean la cuenta
        'max_intentos' => (int) env('LOGIN_MAX_INTENTOS', 3),
        'limite_por_minuto' => (int) env('LIMITE_LOGIN_POR_MINUTO', 20),
        'limite_por_ip_por_minuto' => (int) env('LIMITE_LOGIN_POR_IP_POR_MINUTO', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recuperación de contraseña
    |--------------------------------------------------------------------------
    |
    | El enlace apunta a la pantalla /restablecer del frontend. El token es de
    | un solo uso y vence a los "minutos_vigencia" minutos.
    |
    */

    'recuperacion' => [
        'minutos_vigencia' => (int) env('RECUPERACION_MINUTOS_VIGENCIA', 30),
        'limite_por_minuto' => (int) env('LIMITE_RECUPERACION_POR_MINUTO', 5),
        'url_frontend' => env('FRONTEND_URL', 'http://localhost:5173'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Correo generado
    |--------------------------------------------------------------------------
    */

    'correo' => [
        'dominio' => env('CORREO_DOMINIO', 'mail.com'),
    ],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Autenticación
    |--------------------------------------------------------------------------
    |
    | Un solo guard para la API. El driver "token-sesion" se registra en
    | AppServiceProvider y resuelve el usuario a partir de la tabla sessions
    | (ver App\Auth\GuardSesion). No se usan sesiones de servidor ni proveedores
    | de usuarios de Laravel.
    |
    */

    'defaults' => [
        'guard' => 'api',
    ],

    'guards' => [
        'api' => [
            'driver' => 'token-sesion',
        ],
    ],

    'providers' => [],

];

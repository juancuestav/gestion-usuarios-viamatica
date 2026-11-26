<?php

/*
| Límites de operación de la carga masiva. No son reglas de negocio: la carga
| es síncrona y cada fila calcula un hash Argon2id y valida contra la base, así
| que un archivo de 1 000 filas tarda alrededor de 50 segundos (medido en
| desarrollo). Los tiempos de espera de php-fpm y nginx se fijan en 120 s.
| Para volúmenes mayores, el archivo se divide (o la carga pasa a una cola;
| ver docs/riesgos-y-pendientes).
*/

return [

    'max_filas' => (int) env('CARGA_MASIVA_MAX_FILAS', 1000),

    'max_kb' => (int) env('CARGA_MASIVA_MAX_KB', 5120),

    'tiempo_maximo_segundos' => (int) env('CARGA_MASIVA_TIEMPO_MAXIMO', 120),

    'columnas' => ['identificacion', 'nombres', 'apellidos', 'fecha_nacimiento', 'usuario', 'contrasena'],

];

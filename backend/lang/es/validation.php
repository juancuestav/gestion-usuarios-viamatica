<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    |
    | Solo se incluyen las reglas que usa la aplicación. Las reglas de negocio
    | (usuario, contraseña, identificación) tienen sus propios mensajes en app/Rules.
    |
    */

    'array' => 'El campo :attribute debe ser una lista.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña actual no es correcta.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    'file' => 'El campo :attribute debe ser un archivo.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'file' => 'El archivo :attribute no debe superar los :max kilobytes.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'mimes' => 'El archivo :attribute debe ser de tipo: :values.',
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'file' => 'El archivo :attribute debe tener al menos :min kilobytes.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'present' => 'El campo :attribute debe estar presente.',
    'required' => 'El campo :attribute es obligatorio.',
    'required_with' => 'El campo :attribute es obligatorio cuando se indica :values.',
    'string' => 'El campo :attribute debe ser texto.',
    'uploaded' => 'No se pudo subir el archivo :attribute.',

    /*
    |--------------------------------------------------------------------------
    | Nombres de los campos
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'apellidos' => 'apellidos',
        'archivo' => 'archivo',
        'direccion' => 'dirección',
        'estado' => 'estado',
        'fecha_nacimiento' => 'fecha de nacimiento',
        'identificacion' => 'identificación',
        'identificador' => 'usuario o correo',
        'nombres' => 'nombres',
        'orden' => 'orden',
        'password' => 'contraseña',
        'password_actual' => 'contraseña actual',
        'password_confirmation' => 'confirmación de contraseña',
        'por_pagina' => 'registros por página',
        'rol' => 'rol',
        'token' => 'enlace de recuperación',
        'user_name' => 'usuario',
    ],

];

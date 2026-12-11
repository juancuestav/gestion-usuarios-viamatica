<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BienvenidaController;
use App\Http\Controllers\Api\V1\CargaMasivaController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\RecuperacionPasswordController;
use App\Http\Controllers\Api\V1\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('throttle:recuperacion')->group(function () {
        Route::post('recuperar', [RecuperacionPasswordController::class, 'solicitar']);
        Route::post('restablecer', [RecuperacionPasswordController::class, 'restablecer']);
    });

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('sesion', [AuthController::class, 'sesion']);
    });
});

Route::middleware('auth:api')->group(function () {
    Route::get('menu', [MenuController::class, 'index']);
    Route::get('bienvenida', BienvenidaController::class);
    Route::get('dashboard', DashboardController::class);

    Route::apiResource('usuarios', UsuarioController::class);
    Route::post('usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear']);
    Route::post('usuarios/{usuario}/revocar-sesion', [UsuarioController::class, 'revocarSesion']);
    Route::post('usuarios/{usuario}/enlace-registro', [UsuarioController::class, 'generarEnlace']);

    Route::post('cargas-masivas', CargaMasivaController::class);
});

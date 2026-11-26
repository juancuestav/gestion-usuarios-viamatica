<?php

use App\Exceptions\ExcepcionDeNegocio;
use App\Exceptions\FormatoDeError;
use App\Http\Middleware\AsignarIdSolicitud;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$esApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AsignarIdSolicitud::class);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($esApi): void {
        // Los errores de negocio son respuestas esperadas, no fallas que reportar
        $exceptions->dontReport(ExcepcionDeNegocio::class);

        $exceptions->dontFlash([
            'password',
            'password_confirmation',
            'password_actual',
            'token',
        ]);

        $exceptions->shouldRenderJsonWhen($esApi);

        $exceptions->render(fn (Throwable $e, Request $request) => $esApi($request)
            ? FormatoDeError::respuesta($e, $request)
            : null);
    })->create();

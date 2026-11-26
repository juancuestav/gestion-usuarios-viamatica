<?php

use App\Exceptions\ExcepcionDeNegocio;
use App\Exceptions\FormatoDeError;
use App\Http\Middleware\AsignarIdSolicitud;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\ExigirCabeceraAjax;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$esApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AsignarIdSolicitud::class);
        // Global para que también cubra las respuestas de error (un 401 se genera antes del grupo api)
        $middleware->append(CabecerasSeguridad::class);

        $middleware->api(append: [
            ExigirCabeceraAjax::class,
        ]);

        // API sin pantallas propias: un invitado recibe un 401, nunca una redirección
        $middleware->redirectGuestsTo(null);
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

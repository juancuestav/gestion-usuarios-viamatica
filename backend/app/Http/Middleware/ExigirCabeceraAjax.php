<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Defensa adicional contra CSRF para las solicitudes autenticadas con cookie.
 * Un formulario de otro sitio no puede agregar cabeceras propias, y un fetch
 * de otro origen que lo intente necesita una autorización CORS que la API no da.
 */
class ExigirCabeceraAjax
{
    public function handle(Request $request, Closure $next): Response
    {
        $usaCookie = $request->bearerToken() === null
            && $request->cookies->has(config('seguridad.sesion.cookie'));

        if ($usaCookie && ! $request->isMethodSafe() && $request->header('X-Requested-With') !== 'XMLHttpRequest') {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}

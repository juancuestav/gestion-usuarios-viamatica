<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifica cada solicitud. El identificador va en la cabecera de respuesta,
 * en el campo "referencia" de los errores y en el contexto de cada línea de log,
 * así un error reportado por un usuario se encuentra con un grep.
 */
class AsignarIdSolicitud
{
    public const CABECERA = 'X-Request-Id';

    public const ATRIBUTO = 'id_solicitud';

    public function handle(Request $request, Closure $next): Response
    {
        $entrante = $request->headers->get(self::CABECERA);

        // Se respeta el identificador que envíe el proxy si tiene un formato seguro
        $id = is_string($entrante) && preg_match('/^[A-Za-z0-9-]{8,64}$/', $entrante)
            ? $entrante
            : (string) Str::uuid();

        $request->attributes->set(self::ATRIBUTO, $id);
        Log::withContext(['request_id' => $id]);

        $response = $next($request);
        $response->headers->set(self::CABECERA, $id);

        return $response;
    }
}

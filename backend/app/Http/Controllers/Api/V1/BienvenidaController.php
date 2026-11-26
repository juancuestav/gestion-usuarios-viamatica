<?php

namespace App\Http\Controllers\Api\V1;

use App\Auth\GuardSesion;
use App\Http\Controllers\Controller;
use App\Http\Resources\SesionResource;
use App\Http\Resources\UsuarioResource;
use App\Models\IntentoLogin;
use App\Services\BienvenidaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BienvenidaController extends Controller
{
    public function __invoke(Request $request, BienvenidaService $bienvenida): JsonResponse
    {
        $usuario = $request->user()->load(['persona', 'roles']);
        $actual = $request->attributes->get(GuardSesion::ATRIBUTO_SESION);
        $anterior = $bienvenida->sesionAnterior($usuario, $actual);

        return response()->json(['data' => [
            'usuario' => new UsuarioResource($usuario),
            'sesion_actual' => new SesionResource($actual),
            'ultima_sesion' => $anterior === null ? null : [
                'fecha_ingreso' => $anterior->fecha_ingreso->toIso8601String(),
                'fecha_cierre' => $anterior->fecha_cierre->toIso8601String(),
                'motivo_cierre' => $anterior->motivo_cierre?->value,
                'ip' => $anterior->ip,
            ],
            'intentos_fallidos' => [
                'desde_ultima_sesion' => $bienvenida->intentosFallidosDesde($usuario, $anterior),
                'recientes' => $bienvenida->intentosFallidosRecientes($usuario)->map(fn (IntentoLogin $intento) => [
                    'fecha' => $intento->fecha->toIso8601String(),
                    'ip' => $intento->ip,
                    'resultado' => $intento->resultado->value,
                ]),
            ],
        ]]);
    }
}

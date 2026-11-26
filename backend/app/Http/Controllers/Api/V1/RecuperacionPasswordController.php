<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RestablecerPasswordRequest;
use App\Http\Requests\Auth\SolicitarRecuperacionRequest;
use App\Services\RecuperacionPasswordService;
use Illuminate\Http\JsonResponse;

class RecuperacionPasswordController extends Controller
{
    public function __construct(private readonly RecuperacionPasswordService $recuperacion) {}

    /**
     * Siempre la misma respuesta, exista o no la cuenta.
     */
    public function solicitar(SolicitarRecuperacionRequest $request): JsonResponse
    {
        $this->recuperacion->solicitar($request->string('identificador')->toString(), $request);

        return response()->json([
            'mensaje' => 'Si los datos corresponden a una cuenta registrada, recibirá un correo con las instrucciones para restablecer su contraseña.',
        ], 202);
    }

    public function restablecer(RestablecerPasswordRequest $request): JsonResponse
    {
        $this->recuperacion->restablecer(
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return response()->json([
            'mensaje' => 'Su contraseña fue restablecida. Ya puede ingresar con la nueva contraseña.',
        ]);
    }
}

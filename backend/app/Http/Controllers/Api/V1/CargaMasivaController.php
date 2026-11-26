<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CargaMasiva\CargarUsuariosRequest;
use App\Services\CargaMasivaService;
use Illuminate\Http\JsonResponse;

class CargaMasivaController extends Controller
{
    public function __invoke(CargarUsuariosRequest $request, CargaMasivaService $cargas): JsonResponse
    {
        // La carga es síncrona: cada fila calcula un hash Argon2id
        set_time_limit(config('carga_masiva.tiempo_maximo_segundos'));

        return response()->json(['data' => $cargas->procesar($request->file('archivo'))]);
    }
}

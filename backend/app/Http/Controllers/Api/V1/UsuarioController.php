<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\ActualizarUsuarioRequest;
use App\Http\Requests\Usuarios\CrearUsuarioRequest;
use App\Http\Requests\Usuarios\ListarUsuariosRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(ListarUsuariosRequest $request): AnonymousResourceCollection
    {
        return UsuarioResource::collection($this->usuarios->listar($request->validated()));
    }

    public function store(CrearUsuarioRequest $request): JsonResponse
    {
        $usuario = $this->usuarios->crear($request->validated());

        return (new UsuarioResource($usuario))->response()->setStatusCode(201);
    }

    public function show(Usuario $usuario): UsuarioResource
    {
        Gate::authorize('view', $usuario);

        return new UsuarioResource($usuario
            ->load(['persona', 'roles'])
            ->loadExists(['sesiones as sesion_activa' => fn ($sesiones) => $sesiones->vigentes(now())]));
    }

    public function update(ActualizarUsuarioRequest $request, Usuario $usuario): UsuarioResource
    {
        return new UsuarioResource($this->usuarios->actualizar($usuario, $request->validated(), $request->user()));
    }

    public function destroy(Request $request, Usuario $usuario): Response
    {
        Gate::authorize('delete', $usuario);

        $this->usuarios->eliminar($usuario, $request->user());

        return response()->noContent();
    }
}

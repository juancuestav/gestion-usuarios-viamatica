<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoUsuario;
use App\Exceptions\OperacionNoAplicable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\ActualizarUsuarioRequest;
use App\Http\Requests\Usuarios\CrearUsuarioRequest;
use App\Http\Requests\Usuarios\ListarUsuariosRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Services\BloqueoCuentaService;
use App\Services\RecuperacionPasswordService;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(ListarUsuariosRequest $request): AnonymousResourceCollection
    {
        return UsuarioResource::collection($this->usuarios->listar($request->validated()));
    }

    /**
     * Responde con el enlace de registro, que el administrador comparte con el
     * usuario para que defina su contraseña.
     */
    public function store(CrearUsuarioRequest $request, RecuperacionPasswordService $recuperacion): JsonResponse
    {
        $usuario = $this->usuarios->crear($request->validated());

        return (new UsuarioResource($usuario))
            ->additional(['enlace_registro' => $recuperacion->enlaceDeRegistro($usuario)])
            ->response()
            ->setStatusCode(201);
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
        return new UsuarioResource($this->usuarios->actualizar($usuario, $request->datos(), $request->user()));
    }

    public function destroy(Request $request, Usuario $usuario): Response
    {
        Gate::authorize('delete', $usuario);

        $this->usuarios->eliminar($usuario, $request->user());

        return response()->noContent();
    }

    public function desbloquear(Request $request, Usuario $usuario, BloqueoCuentaService $bloqueos): UsuarioResource
    {
        Gate::authorize('desbloquear', $usuario);

        if (! $bloqueos->desbloquear($usuario, $request->user(), 'api')) {
            throw new OperacionNoAplicable('La cuenta no está bloqueada.');
        }

        return $this->show($usuario->refresh());
    }

    /**
     * Reactiva una cuenta INACTIVA: vuelve a PENDIENTE con un enlace de registro nuevo.
     */
    public function generarEnlace(Usuario $usuario, RecuperacionPasswordService $recuperacion): JsonResponse
    {
        Gate::authorize('generarEnlace', $usuario);

        if ($usuario->status !== EstadoUsuario::Inactivo) {
            throw new OperacionNoAplicable('La cuenta no está inactiva.');
        }

        $enlace = DB::transaction(function () use ($usuario, $recuperacion) {
            $usuario->forceFill(['status' => EstadoUsuario::Pendiente])->save();

            return $recuperacion->enlaceDeRegistro($usuario);
        });

        return $this->show($usuario->refresh())->additional(['enlace_registro' => $enlace])->response();
    }

    public function revocarSesion(Request $request, Usuario $usuario): UsuarioResource
    {
        Gate::authorize('revocarSesion', $usuario);

        $this->usuarios->revocarSesion($usuario, $request->user());

        return $this->show($usuario->refresh());
    }
}

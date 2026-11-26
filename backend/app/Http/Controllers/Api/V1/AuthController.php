<?php

namespace App\Http\Controllers\Api\V1;

use App\Auth\GuardSesion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IniciarSesionRequest;
use App\Http\Resources\SesionResource;
use App\Http\Resources\UsuarioResource;
use App\Services\AutenticacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    public function __construct(private readonly AutenticacionService $autenticacion) {}

    public function login(IniciarSesionRequest $request): JsonResponse
    {
        $resultado = $this->autenticacion->iniciarSesion(
            $request->string('identificador')->toString(),
            $request->string('password')->toString(),
            $request->boolean('forzar'),
            $request,
        );

        return response()
            ->json(['data' => [
                // El token también va en el cuerpo para clientes que no usan cookies (Postman, scripts)
                'token' => $resultado['token'],
                'sesion' => new SesionResource($resultado['sesion']),
                'usuario' => new UsuarioResource($resultado['usuario']->load(['persona', 'roles'])),
            ]])
            ->withCookie($this->cookieDeSesion($resultado['token']));
    }

    public function logout(Request $request): Response
    {
        $this->autenticacion->cerrarSesion($request->attributes->get(GuardSesion::ATRIBUTO_SESION));

        return response()
            ->noContent()
            ->withCookie(cookie()->forget(config('seguridad.sesion.cookie'), '/api'));
    }

    public function sesion(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'sesion' => new SesionResource($request->attributes->get(GuardSesion::ATRIBUTO_SESION)),
            'usuario' => new UsuarioResource($request->user()->load(['persona', 'roles'])),
        ]]);
    }

    /**
     * HttpOnly: JavaScript no puede leer el token. SameSite=Strict: el navegador no
     * lo envía en solicitudes originadas desde otros sitios.
     */
    private function cookieDeSesion(string $token): Cookie
    {
        return cookie(
            name: config('seguridad.sesion.cookie'),
            value: $token,
            minutes: config('seguridad.sesion.horas_maximas') * 60,
            path: '/api',
            secure: config('seguridad.sesion.cookie_segura'),
            httpOnly: true,
            sameSite: 'strict',
        );
    }
}

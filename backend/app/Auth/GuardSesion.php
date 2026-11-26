<?php

namespace App\Auth;

use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Exceptions\FormatoDeError;
use App\Models\Usuario;
use App\Services\SesionService;
use Illuminate\Http\Request;

/**
 * Resuelve el usuario autenticado a partir del token de sesión.
 *
 * El token llega en la cookie HttpOnly (frontend) o como Bearer (otros clientes).
 * La tabla sessions es la única fuente de verdad: si la sesión no está vigente,
 * se deja el motivo en la solicitud para que el 401 diga por qué.
 */
class GuardSesion
{
    public const ATRIBUTO_SESION = 'sesion_actual';

    public function __construct(private readonly SesionService $sesiones) {}

    public function __invoke(Request $request): ?Usuario
    {
        $token = $request->bearerToken() ?? $request->cookie(config('seguridad.sesion.cookie'));

        if (! is_string($token) || $token === '') {
            return null;
        }

        $sesion = $this->sesiones->buscarPorToken($token);

        if ($sesion === null) {
            return null;
        }

        $ahora = now();

        if (! $sesion->estaVigente($ahora)) {
            $motivo = $sesion->motivo_cierre ?? MotivoCierreSesion::Expirada;
            $request->attributes->set(FormatoDeError::ATRIBUTO_AUTENTICACION, $motivo->errorAutenticacion());

            return null;
        }

        // Defensa adicional: una cuenta bloqueada o eliminada no conserva acceso aunque
        // su sesión siga abierta (el usuario eliminado no se carga por el borrado lógico).
        $usuario = $sesion->usuario;

        if ($usuario === null || $usuario->status !== EstadoUsuario::Activo) {
            $this->sesiones->cerrar($sesion, MotivoCierreSesion::Revocada, $ahora);
            $request->attributes->set(FormatoDeError::ATRIBUTO_AUTENTICACION, MotivoCierreSesion::Revocada->errorAutenticacion());

            return null;
        }

        $this->sesiones->registrarActividad($sesion, $ahora);
        $request->attributes->set(self::ATRIBUTO_SESION, $sesion);

        return $usuario;
    }
}

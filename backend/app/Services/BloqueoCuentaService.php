<?php

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Models\Usuario;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BloqueoCuentaService
{
    public function __construct(
        private readonly SesionService $sesiones,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * Suma un intento fallido y bloquea la cuenta al llegar al máximo. Debe llamarse
     * con la fila del usuario bloqueada (lockForUpdate), así el conteo es exacto
     * aunque lleguen varios intentos a la vez.
     */
    public function registrarFallo(Usuario $usuario, CarbonInterface $ahora): void
    {
        $usuario->intentos_fallidos++;

        if ($usuario->intentos_fallidos >= config('seguridad.login.max_intentos')) {
            $usuario->status = EstadoUsuario::Bloqueado;

            // Una cuenta bloqueada no conserva sesiones abiertas
            $vigente = $this->sesiones->vigente($usuario, $ahora);
            if ($vigente !== null) {
                $this->sesiones->cerrar($vigente, MotivoCierreSesion::Revocada, $ahora);
                $usuario->session_active = false;
            }

            $this->auditoria->registrarDelSistema(AccionAuditoria::CuentaBloqueada, 'usuarios', $usuario->id_usuario, [
                'motivo' => 'intentos_fallidos',
                'intentos_fallidos' => $usuario->intentos_fallidos,
            ]);
        }

        $usuario->save();
    }

    /**
     * @param  Usuario|null  $actor  administrador que desbloquea; null desde la consola
     * @return bool false si la cuenta no estaba bloqueada
     */
    public function desbloquear(Usuario $usuario, ?Usuario $actor, string $origen): bool
    {
        return DB::transaction(function () use ($usuario, $actor, $origen) {
            $usuario = Usuario::query()->whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();

            if ($usuario->status !== EstadoUsuario::Bloqueado) {
                return false;
            }

            $usuario->forceFill([
                'status' => EstadoUsuario::Activo,
                'intentos_fallidos' => 0,
            ])->save();

            $datos = [
                'antes' => ['status' => EstadoUsuario::Bloqueado->value],
                'despues' => ['status' => EstadoUsuario::Activo->value],
                'origen' => $origen,
            ];

            $actor === null
                ? $this->auditoria->registrarDelSistema(AccionAuditoria::CuentaDesbloqueada, 'usuarios', $usuario->id_usuario, $datos)
                : $this->auditoria->registrar(AccionAuditoria::CuentaDesbloqueada, 'usuarios', $usuario->id_usuario, $datos, $actor);

            return true;
        });
    }
}

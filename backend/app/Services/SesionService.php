<?php

namespace App\Services;

use App\Enums\MotivoCierreSesion;
use App\Models\Sesion;
use App\Models\Usuario;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Ciclo de vida de las sesiones (tabla sessions). El token nunca se guarda:
 * solo su SHA-256, así una copia de la base no permite usar sesiones vigentes.
 */
class SesionService
{
    /**
     * @return array{0: Sesion, 1: string} la sesión creada y el token en claro (solo se entrega una vez)
     */
    public function crear(Usuario $usuario, Request $request, CarbonInterface $ahora): array
    {
        $token = bin2hex(random_bytes(32));

        $sesion = Sesion::create([
            'id_usuario' => $usuario->id_usuario,
            'fecha_ingreso' => $ahora,
            'fecha_cierre' => $this->cierrePrevisto($ahora, $ahora),
            'token_hash' => $this->hash($token),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        $usuario->forceFill(['session_active' => true])->save();

        return [$sesion, $token];
    }

    public function buscarPorToken(string $token): ?Sesion
    {
        return Sesion::query()
            ->with('usuario.roles')
            ->where('token_hash', $this->hash($token))
            ->first();
    }

    public function vigente(Usuario $usuario, CarbonInterface $ahora): ?Sesion
    {
        return Sesion::query()
            ->where('id_usuario', $usuario->id_usuario)
            ->vigentes($ahora)
            ->first();
    }

    /**
     * Fija la hora real del cierre. Si la sesión ya había expirado por tiempo se
     * conserva su hora de expiración, que es cuando de verdad terminó.
     */
    public function cerrar(Sesion $sesion, MotivoCierreSesion $motivo, CarbonInterface $ahora): void
    {
        if ($sesion->estaVigente($ahora)) {
            $sesion->fecha_cierre = $ahora;
        }

        $sesion->motivo_cierre ??= $motivo;
        $sesion->save();

        if ($motivo !== MotivoCierreSesion::Reemplazada) {
            Usuario::query()
                ->whereKey($sesion->id_usuario)
                ->update(['session_active' => 'N']);
        }
    }

    /**
     * Desliza la expiración con la actividad. Escribe como máximo una vez por minuto
     * y solo si la sesión sigue vigente: el UPDATE condicional impide reabrir una
     * sesión que otra solicitud acaba de cerrar.
     */
    public function registrarActividad(Sesion $sesion, CarbonInterface $ahora): void
    {
        $nuevoCierre = $this->cierrePrevisto($sesion->fecha_ingreso, $ahora);

        if ($nuevoCierre->lessThan($sesion->fecha_cierre->copy()->addMinute())) {
            return;
        }

        $actualizadas = Sesion::query()
            ->whereKey($sesion->id_session)
            ->where('fecha_cierre', '>', $ahora)
            ->update(['fecha_cierre' => $nuevoCierre]);

        if ($actualizadas === 1) {
            $sesion->fecha_cierre = $nuevoCierre;
            $sesion->syncOriginalAttribute('fecha_cierre');
        }
    }

    /**
     * Cierra el ciclo de las sesiones que vencieron por tiempo: les asigna el motivo
     * EXPIRADA y apaga el indicador session_active de quienes ya no tienen sesión.
     *
     * @return array{sesiones: int, usuarios: int}
     */
    public function sincronizarExpiradas(CarbonInterface $ahora): array
    {
        $sesiones = Sesion::query()
            ->whereNull('motivo_cierre')
            ->where('fecha_cierre', '<=', $ahora)
            ->update(['motivo_cierre' => MotivoCierreSesion::Expirada->value]);

        $usuarios = Usuario::withTrashed()
            ->where('session_active', 'S')
            ->whereDoesntHave('sesiones', fn ($query) => $query->vigentes($ahora))
            ->update(['session_active' => 'N']);

        return ['sesiones' => $sesiones, 'usuarios' => $usuarios];
    }

    /**
     * Cierre previsto: la expiración por inactividad, sin pasar del tiempo máximo.
     */
    public function cierrePrevisto(CarbonInterface $fechaIngreso, CarbonInterface $ultimaActividad): CarbonInterface
    {
        $porInactividad = $ultimaActividad->copy()->addMinutes(config('seguridad.sesion.minutos_inactividad'));
        $maximo = $fechaIngreso->copy()->addHours(config('seguridad.sesion.horas_maximas'));

        return $porInactividad->min($maximo);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

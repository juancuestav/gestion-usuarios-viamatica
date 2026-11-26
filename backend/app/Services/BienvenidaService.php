<?php

namespace App\Services;

use App\Enums\ResultadoIntento;
use App\Models\IntentoLogin;
use App\Models\Sesion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BienvenidaService
{
    /** Resultados que cuentan como intento fallido: la contraseña no era válida o la cuenta estaba bloqueada. */
    public const RESULTADOS_FALLIDOS = [
        ResultadoIntento::CredencialesInvalidas,
        ResultadoIntento::CuentaBloqueada,
    ];

    private const INTENTOS_RECIENTES = 5;

    /**
     * La sesión anterior a la actual: con sesión única, ya está cerrada.
     */
    public function sesionAnterior(Usuario $usuario, Sesion $actual): ?Sesion
    {
        return Sesion::query()
            ->where('id_usuario', $usuario->id_usuario)
            ->where('id_session', '<>', $actual->id_session)
            ->where('fecha_ingreso', '<=', $actual->fecha_ingreso)
            ->orderByDesc('fecha_ingreso')
            ->first();
    }

    /**
     * Intentos fallidos desde el ingreso anterior: lo que ocurrió con la cuenta
     * mientras el usuario no estaba. Sin ingreso anterior, cuenta todos.
     * La consulta usa el índice (id_usuario, fecha DESC) de intentos_login.
     */
    public function intentosFallidosDesde(Usuario $usuario, ?Sesion $anterior): int
    {
        return $this->intentosFallidos($usuario)
            ->when($anterior, fn ($consulta) => $consulta->where('fecha', '>', $anterior->fecha_ingreso))
            ->count();
    }

    /**
     * @return Collection<int, IntentoLogin>
     */
    public function intentosFallidosRecientes(Usuario $usuario): Collection
    {
        return $this->intentosFallidos($usuario)
            ->orderByDesc('fecha')
            ->limit(self::INTENTOS_RECIENTES)
            ->get(['fecha', 'ip', 'resultado']);
    }

    /**
     * @return Builder<IntentoLogin>
     */
    private function intentosFallidos(Usuario $usuario): Builder
    {
        return IntentoLogin::query()
            ->where('id_usuario', $usuario->id_usuario)
            ->whereIn('resultado', self::RESULTADOS_FALLIDOS);
    }
}

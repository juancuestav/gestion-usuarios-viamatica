<?php

namespace App\Services;

use App\Enums\EstadoUsuario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores del dashboard. Cada grupo es una sola consulta con agregados
 * condicionales (SUM con CASE), que es SQL estándar: funciona igual en otros motores.
 */
class DashboardService
{
    public function indicadores(): array
    {
        $ahora = CarbonImmutable::now();
        $inicioHoy = $ahora->setTimezone(config('app.zona_horaria_local'))->startOfDay()->utc();
        $inicioSemana = $inicioHoy->subDays(6);

        return [
            'periodos' => [
                'hoy_desde' => $inicioHoy->toIso8601String(),
                'semana_desde' => $inicioSemana->toIso8601String(),
            ],
            'cuentas' => $this->cuentas(),
            'sesiones' => $this->sesiones($ahora, $inicioHoy, $inicioSemana),
            'intentos_fallidos' => $this->intentosFallidos($inicioHoy, $inicioSemana),
        ];
    }

    private function cuentas(): array
    {
        $fila = DB::table('usuarios')
            ->selectRaw('SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS total')
            ->selectRaw('SUM(CASE WHEN deleted_at IS NULL AND status = ? THEN 1 ELSE 0 END) AS activas', [EstadoUsuario::Activo->value])
            ->selectRaw('SUM(CASE WHEN deleted_at IS NULL AND status = ? THEN 1 ELSE 0 END) AS bloqueadas', [EstadoUsuario::Bloqueado->value])
            ->selectRaw('SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS eliminadas')
            ->first();

        return $this->enteros($fila);
    }

    private function sesiones(CarbonImmutable $ahora, CarbonImmutable $inicioHoy, CarbonImmutable $inicioSemana): array
    {
        $fila = DB::table('sessions')
            ->selectRaw('SUM(CASE WHEN fecha_cierre > ? THEN 1 ELSE 0 END) AS activas', [$ahora])
            ->selectRaw('SUM(CASE WHEN fecha_ingreso >= ? THEN 1 ELSE 0 END) AS hoy', [$inicioHoy])
            ->selectRaw('COUNT(*) AS semana')
            // Una sesión vigente dura como máximo unas horas: siempre entra en la semana
            ->where('fecha_ingreso', '>=', $inicioSemana)
            ->first();

        return $this->enteros($fila);
    }

    private function intentosFallidos(CarbonImmutable $inicioHoy, CarbonImmutable $inicioSemana): array
    {
        $fila = DB::table('intentos_login')
            ->selectRaw('SUM(CASE WHEN fecha >= ? THEN 1 ELSE 0 END) AS hoy', [$inicioHoy])
            ->selectRaw('COUNT(*) AS semana')
            ->whereIn('resultado', array_map(fn ($resultado) => $resultado->value, BienvenidaService::RESULTADOS_FALLIDOS))
            ->where('fecha', '>=', $inicioSemana)
            ->first();

        return $this->enteros($fila);
    }

    /**
     * SUM sobre cero filas devuelve NULL: se normaliza a 0.
     */
    private function enteros(object $fila): array
    {
        return array_map(fn ($valor) => (int) $valor, (array) $fila);
    }
}

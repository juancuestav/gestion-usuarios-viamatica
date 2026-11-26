<?php

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;

/**
 * Registra cambios de estado y acciones administrativas. Se llama dentro de la
 * misma transacción que el cambio: si la auditoría falla, el cambio se revierte.
 */
class AuditoriaService
{
    /**
     * Lista blanca: solo estos campos pueden quedar en el registro. Un campo nuevo
     * no se audita hasta agregarlo aquí, así ningún secreto se filtra por omisión.
     */
    private const CAMPOS_PERMITIDOS = [
        'antes', 'despues', 'campos', 'motivo', 'origen',
        'user_name', 'mail', 'status', 'session_active', 'intentos_fallidos', 'roles',
        'nombres', 'apellidos', 'identificacion', 'fecha_nacimiento',
        'id_session', 'archivo', 'hash_archivo', 'total', 'creadas', 'omitidas', 'con_error',
    ];

    /**
     * Acción de una persona: si no se indica el actor, es el usuario autenticado.
     */
    public function registrar(
        AccionAuditoria $accion,
        string $entidad,
        ?int $idEntidad,
        array $datos = [],
        ?Usuario $actor = null,
    ): Auditoria {
        return $this->guardar($accion, $entidad, $idEntidad, $datos, $actor ?? Auth::user());
    }

    /**
     * Acción originada por el sistema (bloqueo automático, comandos de consola).
     */
    public function registrarDelSistema(AccionAuditoria $accion, string $entidad, ?int $idEntidad, array $datos = []): Auditoria
    {
        return $this->guardar($accion, $entidad, $idEntidad, $datos, null);
    }

    private function guardar(AccionAuditoria $accion, string $entidad, ?int $idEntidad, array $datos, ?Usuario $actor): Auditoria
    {
        return Auditoria::create([
            'id_usuario' => $actor?->id_usuario,
            'accion' => $accion,
            'entidad' => $entidad,
            'id_entidad' => $idEntidad,
            'datos' => $datos === [] ? null : $this->sanear($datos),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'fecha' => now(),
        ]);
    }

    private function sanear(array $datos): array
    {
        $limpio = [];

        foreach ($datos as $clave => $valor) {
            if (is_string($clave) && ! in_array($clave, self::CAMPOS_PERMITIDOS, true)) {
                continue;
            }

            $limpio[$clave] = is_array($valor) ? $this->sanear($valor) : $valor;
        }

        return $limpio;
    }
}

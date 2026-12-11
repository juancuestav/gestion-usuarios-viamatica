<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Usuario
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actor = $request->user();

        return [
            'id' => $this->id_usuario,
            'user_name' => $this->user_name,
            'mail' => $this->mail,
            'status' => $this->status->value,
            'intentos_fallidos' => $this->intentos_fallidos,
            'sesion_activa' => $this->whenHas('sesion_activa', fn () => (bool) $this->sesion_activa),
            'creado_en' => $this->created_at?->toIso8601String(),
            'persona' => $this->whenLoaded('persona', fn () => [
                'nombres' => $this->persona->nombres,
                'apellidos' => $this->persona->apellidos,
                'identificacion' => $this->persona->identificacion,
                'fecha_nacimiento' => $this->persona->fecha_nacimiento?->format('Y-m-d'),
            ]),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('rol_name')->values()),
            'es_administrador' => $this->whenLoaded('roles', fn () => $this->esAdministrador()),
            // Calculados con la misma policy que protege la API: el frontend no repite las reglas
            'permisos' => $this->when($actor !== null, fn () => [
                'editar' => $actor->can('update', $this->resource),
                'eliminar' => $actor->can('delete', $this->resource),
                'desbloquear' => $actor->can('desbloquear', $this->resource),
                'revocar_sesion' => $actor->can('revocarSesion', $this->resource),
                'generar_enlace' => $actor->can('generarEnlace', $this->resource),
            ]),
        ];
    }
}

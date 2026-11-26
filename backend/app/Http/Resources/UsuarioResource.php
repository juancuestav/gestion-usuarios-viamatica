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
        return [
            'id' => $this->id_usuario,
            'user_name' => $this->user_name,
            'mail' => $this->mail,
            'status' => $this->status->value,
            'persona' => $this->whenLoaded('persona', fn () => [
                'nombres' => $this->persona->nombres,
                'apellidos' => $this->persona->apellidos,
                'identificacion' => $this->persona->identificacion,
                'fecha_nacimiento' => $this->persona->fecha_nacimiento?->format('Y-m-d'),
            ]),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('rol_name')->values()),
        ];
    }
}

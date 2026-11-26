<?php

namespace App\Http\Resources;

use App\Models\RolOpcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RolOpcion
 */
class OpcionMenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nombre' => $this->nombre_opcion,
            'ruta' => $this->ruta,
            'icono' => $this->icono,
            'orden' => $this->orden,
        ];
    }
}

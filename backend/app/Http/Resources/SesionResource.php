<?php

namespace App\Http\Resources;

use App\Models\Sesion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Sesion
 */
class SesionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'fecha_ingreso' => $this->fecha_ingreso->toIso8601String(),
            'expira_en' => $this->fecha_cierre->toIso8601String(),
            'ip' => $this->ip,
        ];
    }
}

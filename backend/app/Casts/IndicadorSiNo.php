<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Indicador char(1) con valores 'S'/'N', expuesto como booleano.
 *
 * @implements CastsAttributes<bool, bool>
 */
class IndicadorSiNo implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): bool
    {
        return $value === 'S';
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value ? 'S' : 'N';
    }
}

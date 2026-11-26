<?php

namespace App\Casts;

use BackedEnum;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Enum guardado en una columna char(n). PostgreSQL devuelve el valor con
 * relleno de espacios hasta n caracteres, así que se recorta antes de convertirlo.
 *
 * @implements CastsAttributes<BackedEnum|null, BackedEnum|string|null>
 */
class EnumChar implements CastsAttributes
{
    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public function __construct(private readonly string $enum) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?BackedEnum
    {
        return $value === null ? null : $this->enum::from(rtrim($value));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof BackedEnum ? $value->value : $this->enum::from($value)->value;
    }
}

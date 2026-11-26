<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Opción del menú (tabla rol_opciones del modelo propuesto). Qué rol la ve se
 * define en rol_rol_opciones: el menú se arma desde la base de datos.
 */
class RolOpcion extends Model
{
    public $timestamps = false;

    protected $table = 'rol_opciones';

    protected $primaryKey = 'id_opcion';

    protected $fillable = [
        'nombre_opcion',
        'ruta',
        'icono',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_rol_opciones', 'id_opcion', 'id_rol');
    }
}

<?php

namespace App\Models;

use App\Casts\EnumChar;
use App\Casts\IndicadorSiNo;
use App\Enums\EstadoUsuario;
use App\Enums\NombreRol;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'user_name',
        'password',
        'mail',
        'id_persona',
        'session_active',
        'status',
        'intentos_fallidos',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Los mismos valores por defecto de la migración, para que un usuario recién
     * creado los tenga sin volver a leerlo de la base.
     */
    protected $attributes = [
        'session_active' => 'N',
        'status' => 'ACTIVO',
        'intentos_fallidos' => 0,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'session_active' => IndicadorSiNo::class,
            'status' => EnumChar::class.':'.EstadoUsuario::class,
            'intentos_fallidos' => 'integer',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_usuarios', 'id_usuario', 'id_rol');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(Sesion::class, 'id_usuario', 'id_usuario');
    }

    public function esAdministrador(): bool
    {
        return $this->roles->contains('rol_name', NombreRol::Administrador->value);
    }
}

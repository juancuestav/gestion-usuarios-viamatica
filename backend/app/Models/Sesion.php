<?php

namespace App\Models;

use App\Enums\MotivoCierreSesion;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sesión de un usuario (tabla sessions del modelo propuesto).
 *
 * fecha_cierre es obligatoria: mientras la sesión está activa guarda el cierre
 * previsto (cuándo expira) y, al cerrarse, la hora real del cierre. Una sesión
 * está vigente mientras fecha_cierre sea posterior al momento actual.
 */
class Sesion extends Model
{
    public $timestamps = false;

    protected $table = 'sessions';

    protected $primaryKey = 'id_session';

    protected $fillable = [
        'id_usuario',
        'fecha_ingreso',
        'fecha_cierre',
        'token_hash',
        'motivo_cierre',
        'ip',
        'user_agent',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'datetime',
            'fecha_cierre' => 'datetime',
            'motivo_cierre' => MotivoCierreSesion::class,
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function estaVigente(CarbonInterface $ahora): bool
    {
        return $this->fecha_cierre->greaterThan($ahora);
    }

    /**
     * @param  Builder<Sesion>  $query
     */
    public function scopeVigentes(Builder $query, CarbonInterface $ahora): void
    {
        $query->where('fecha_cierre', '>', $ahora);
    }
}

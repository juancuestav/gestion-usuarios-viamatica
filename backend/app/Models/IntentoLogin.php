<?php

namespace App\Models;

use App\Enums\ResultadoIntento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntentoLogin extends Model
{
    public $timestamps = false;

    protected $table = 'intentos_login';

    protected $primaryKey = 'id_intento';

    protected $fillable = [
        'id_usuario',
        'resultado',
        'fecha',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'resultado' => ResultadoIntento::class,
            'fecha' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

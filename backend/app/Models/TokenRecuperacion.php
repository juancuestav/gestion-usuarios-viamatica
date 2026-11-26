<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenRecuperacion extends Model
{
    public $timestamps = false;

    protected $table = 'tokens_recuperacion';

    protected $primaryKey = 'id_token';

    protected $fillable = [
        'id_usuario',
        'token_hash',
        'fecha_solicitud',
        'expira_en',
        'usado_en',
        'ip_solicitud',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'expira_en' => 'datetime',
            'usado_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

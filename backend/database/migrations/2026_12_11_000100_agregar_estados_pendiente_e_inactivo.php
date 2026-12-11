<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PENDIENTE: la cuenta se creó y el usuario aún no define su contraseña con el
 * enlace de registro. INACTIVO: el enlace venció sin usarse.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE usuarios
                DROP CONSTRAINT usuarios_status_valido,
                ADD CONSTRAINT usuarios_status_valido
                    CHECK (status IN ('ACTIVO', 'BLOQUEADO', 'PENDIENTE', 'INACTIVO'))
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE usuarios
                DROP CONSTRAINT usuarios_status_valido,
                ADD CONSTRAINT usuarios_status_valido
                    CHECK (status IN ('ACTIVO', 'BLOQUEADO'))
            SQL);
    }
};

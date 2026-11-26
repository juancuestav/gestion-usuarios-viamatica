<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permite combinar igualdad de enteros con solapamiento de rangos en un índice GiST
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('sessions', function (Blueprint $table) {
            // El modelo propuesto no define PK; hace falta para cerrar o revocar una sesión concreta
            $table->increments('id_session');

            // FechaCierre es obligatoria en el diseño: mientras la sesión está activa guarda
            // el cierre previsto (expiración) y al cerrarse, la hora real del cierre.
            $table->timestamp('fecha_ingreso');
            $table->timestamp('fecha_cierre');
            $table->integer('id_usuario');

            // Agregados
            $table->char('token_hash', 64)->unique();
            $table->string('motivo_cierre', 20)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios');
        });

        DB::statement('CREATE INDEX sessions_usuario_ingreso_index ON sessions (id_usuario, fecha_ingreso DESC)');

        // Única sesión activa garantizada por la base: dos sesiones del mismo usuario
        // no pueden tener intervalos [ingreso, cierre) que se solapen.
        DB::statement(<<<'SQL'
            ALTER TABLE sessions
                ADD CONSTRAINT sessions_sin_solapamiento
                    EXCLUDE USING gist (
                        id_usuario WITH =,
                        tsrange(fecha_ingreso, fecha_cierre, '[)') WITH &&
                    )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};

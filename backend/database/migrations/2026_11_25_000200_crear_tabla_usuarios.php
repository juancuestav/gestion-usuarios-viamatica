<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            // Campos del modelo propuesto
            $table->increments('id_usuario');
            $table->string('user_name', 50);
            // VARCHAR2(50) en el diseño: un hash Argon2id ocupa ~97 caracteres
            $table->string('password', 255);
            $table->string('mail', 120)->unique();
            $table->char('session_active', 1)->default('N');
            $table->integer('id_persona')->unique();
            $table->char('status', 20)->default('ACTIVO');

            // Agregados
            $table->smallInteger('intentos_fallidos')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_persona')->references('id_persona')->on('persona');
        });

        DB::statement('CREATE UNIQUE INDEX usuarios_user_name_unique ON usuarios (lower(user_name))');

        DB::statement(<<<'SQL'
            ALTER TABLE usuarios
                ADD CONSTRAINT usuarios_status_valido
                    CHECK (status IN ('ACTIVO', 'BLOQUEADO')),
                ADD CONSTRAINT usuarios_session_active_valido
                    CHECK (session_active IN ('S', 'N'))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};

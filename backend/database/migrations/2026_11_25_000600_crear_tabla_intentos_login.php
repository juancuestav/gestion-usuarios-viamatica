<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intentos_login', function (Blueprint $table) {
            // Registro que crece con cada intento de ingreso: bigint
            $table->bigIncrements('id_intento');
            // Null cuando el identificador no corresponde a ninguna cuenta
            $table->integer('id_usuario')->nullable();
            $table->string('resultado', 30);
            $table->timestamp('fecha');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $table->index('fecha');
        });

        // Consultas por usuario ordenadas por fecha (bienvenida: intentos desde el último ingreso)
        DB::statement('CREATE INDEX intentos_login_usuario_fecha_index ON intentos_login (id_usuario, fecha DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_login');
    }
};

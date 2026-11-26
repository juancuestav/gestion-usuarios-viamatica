<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            // Tabla de registro que crece sin tope: bigint
            $table->bigIncrements('id_auditoria');
            // Quién ejecutó la acción; null cuando la origina el sistema (bloqueo automático, consola)
            $table->integer('id_usuario')->nullable();
            $table->string('accion', 50);
            $table->string('entidad', 50);
            $table->integer('id_entidad')->nullable();
            $table->jsonb('datos')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('fecha');

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $table->index(['entidad', 'id_entidad']);
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};

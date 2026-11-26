<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tokens_recuperacion', function (Blueprint $table) {
            $table->increments('id_token');
            $table->integer('id_usuario');
            // Solo el SHA-256: el token en claro viaja únicamente en el correo
            $table->char('token_hash', 64)->unique();
            $table->timestamp('fecha_solicitud');
            $table->timestamp('expira_en');
            $table->timestamp('usado_en')->nullable();
            $table->string('ip_solicitud', 45)->nullable();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $table->index('id_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tokens_recuperacion');
    }
};

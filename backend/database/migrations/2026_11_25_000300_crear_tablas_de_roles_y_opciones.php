<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol', function (Blueprint $table) {
            $table->increments('id_rol');
            $table->string('rol_name', 50)->unique();
        });

        Schema::create('rol_usuarios', function (Blueprint $table) {
            $table->integer('id_rol');
            $table->integer('id_usuario');

            $table->primary(['id_rol', 'id_usuario']);
            // La PK empieza por id_rol; buscar los roles de un usuario necesita su propio índice
            $table->index('id_usuario');

            $table->foreign('id_rol')->references('id_rol')->on('rol');
            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios');
        });

        Schema::create('rol_opciones', function (Blueprint $table) {
            $table->increments('id_opcion');
            $table->string('nombre_opcion', 50);

            // Agregados: sin ruta, ícono y orden no se puede construir el menú
            $table->string('ruta', 100)->unique();
            $table->string('icono', 50)->nullable();
            $table->smallInteger('orden')->default(0);
        });

        Schema::create('rol_rol_opciones', function (Blueprint $table) {
            $table->integer('id_rol');
            $table->integer('id_opcion');

            $table->primary(['id_rol', 'id_opcion']);

            $table->foreign('id_rol')->references('id_rol')->on('rol');
            $table->foreign('id_opcion')->references('id_opcion')->on('rol_opciones');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_rol_opciones');
        Schema::dropIfExists('rol_opciones');
        Schema::dropIfExists('rol_usuarios');
        Schema::dropIfExists('rol');
    }
};

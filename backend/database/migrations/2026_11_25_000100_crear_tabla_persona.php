<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persona', function (Blueprint $table) {
            $table->increments('id_persona');
            $table->string('nombres', 60);
            $table->string('apellidos', 60);
            $table->string('identificacion', 10)->unique();
            $table->date('fecha_nacimiento');
            $table->timestamps();
            $table->softDeletes();
        });

        // Reglas de identificación del enunciado. La de dígitos repetidos usa
        // alternancia explícita en lugar de retrorreferencias para que sea portable.
        DB::statement(<<<'SQL'
            ALTER TABLE persona
                ADD CONSTRAINT persona_identificacion_diez_digitos
                    CHECK (identificacion ~ '^[0-9]{10}$'),
                ADD CONSTRAINT persona_identificacion_sin_cuatro_iguales
                    CHECK (identificacion !~ '(0000|1111|2222|3333|4444|5555|6666|7777|8888|9999)')
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('persona');
    }
};

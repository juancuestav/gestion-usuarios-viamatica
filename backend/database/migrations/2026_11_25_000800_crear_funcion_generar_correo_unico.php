<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_generar_correo_unico(p_base varchar, p_dominio varchar)
            RETURNS varchar
            LANGUAGE plpgsql
            AS $$
            DECLARE
                v_correo varchar := p_base || '@' || p_dominio;
                v_max_sufijo integer;
            BEGIN
                IF p_base !~ '^[a-z]+$' THEN
                    RAISE EXCEPTION 'Base de correo inválida: %', p_base;
                END IF;

                -- Serializa las altas que comparten la misma base. El bloqueo se libera al
                -- terminar la transacción que llama a la función, es decir, después del
                -- INSERT: la siguiente alta con la misma base ya ve el correo asignado.
                PERFORM pg_advisory_xact_lock(hashtext('correo:' || p_base));

                -- Incluye los usuarios eliminados lógicamente: un correo nunca se reutiliza
                IF NOT EXISTS (SELECT 1 FROM usuarios WHERE mail = v_correo) THEN
                    RETURN v_correo;
                END IF;

                SELECT max(substring(mail FROM '^' || p_base || '([0-9]+)@')::integer)
                  INTO v_max_sufijo
                  FROM usuarios
                 WHERE mail LIKE p_base || '%@' || p_dominio
                   AND mail ~ ('^' || p_base || '[0-9]+@');

                RETURN p_base || (coalesce(v_max_sufijo, 0) + 1) || '@' || p_dominio;
            END;
            $$;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_generar_correo_unico(varchar, varchar)');
    }
};

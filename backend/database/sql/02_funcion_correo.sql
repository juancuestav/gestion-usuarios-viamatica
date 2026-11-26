-- Función fn_generar_correo_unico(p_base, p_dominio).
-- Devuelve base@dominio o, si ya existe, base{n}@dominio con el siguiente sufijo libre.
-- Toma un advisory lock por base que dura hasta el fin de la transacción: dos altas
-- simultáneas con la misma base se serializan y obtienen sufijos distintos. Debe
-- llamarse dentro de la misma transacción del INSERT; el índice único de mail es
-- la última defensa.
-- Extraída de la base con pg_get_functiondef; se crea en la migración correspondiente.

CREATE OR REPLACE FUNCTION public.fn_generar_correo_unico(p_base character varying, p_dominio character varying)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$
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
$function$

;

-- Esquema completo de la base gestion_usuarios (PostgreSQL 17).
-- Generado desde las migraciones con:
--   docker compose exec -T db pg_dump -U gestion --schema-only --no-owner --no-privileges gestion_usuarios
-- Para cargarlo sin Laravel (base vacía):
--   docker compose exec -T db psql -U gestion -d gestion_usuarios < backend/database/sql/01_esquema.sql
-- La fuente de verdad son las migraciones de backend/database/migrations.

--
-- PostgreSQL database dump
--

\restrict sJyWez7RNdAmjt1ZhXemeJ5F6ZHHV8g1YmKEqYM8lZj5SOAL0OUIOZR9yEnjNng

-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: btree_gist; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;


--
-- Name: EXTENSION btree_gist; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION btree_gist IS 'support for indexing common datatypes in GiST';


--
-- Name: fn_generar_correo_unico(character varying, character varying); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_generar_correo_unico(p_base character varying, p_dominio character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $_$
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
$_$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: auditoria; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auditoria (
    id_auditoria bigint NOT NULL,
    id_usuario integer,
    accion character varying(50) NOT NULL,
    entidad character varying(50) NOT NULL,
    id_entidad integer,
    datos jsonb,
    ip character varying(45),
    fecha timestamp(0) without time zone NOT NULL
);


--
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.auditoria_id_auditoria_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.auditoria_id_auditoria_seq OWNED BY public.auditoria.id_auditoria;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: intentos_login; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.intentos_login (
    id_intento bigint NOT NULL,
    id_usuario integer,
    resultado character varying(30) NOT NULL,
    fecha timestamp(0) without time zone NOT NULL,
    ip character varying(45),
    user_agent character varying(255)
);


--
-- Name: intentos_login_id_intento_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.intentos_login_id_intento_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: intentos_login_id_intento_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.intentos_login_id_intento_seq OWNED BY public.intentos_login.id_intento;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: persona; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.persona (
    id_persona integer NOT NULL,
    nombres character varying(60) NOT NULL,
    apellidos character varying(60) NOT NULL,
    identificacion character varying(10) NOT NULL,
    fecha_nacimiento date NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT persona_identificacion_diez_digitos CHECK (((identificacion)::text ~ '^[0-9]{10}$'::text)),
    CONSTRAINT persona_identificacion_sin_cuatro_iguales CHECK (((identificacion)::text !~ '(0000|1111|2222|3333|4444|5555|6666|7777|8888|9999)'::text))
);


--
-- Name: persona_id_persona_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.persona_id_persona_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: persona_id_persona_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.persona_id_persona_seq OWNED BY public.persona.id_persona;


--
-- Name: rol; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol (
    id_rol integer NOT NULL,
    rol_name character varying(50) NOT NULL
);


--
-- Name: rol_id_rol_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rol_id_rol_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rol_id_rol_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rol_id_rol_seq OWNED BY public.rol.id_rol;


--
-- Name: rol_opciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_opciones (
    id_opcion integer NOT NULL,
    nombre_opcion character varying(50) NOT NULL,
    ruta character varying(100) NOT NULL,
    icono character varying(50),
    orden smallint DEFAULT '0'::smallint NOT NULL
);


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rol_opciones_id_opcion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rol_opciones_id_opcion_seq OWNED BY public.rol_opciones.id_opcion;


--
-- Name: rol_rol_opciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_rol_opciones (
    id_rol integer NOT NULL,
    id_opcion integer NOT NULL
);


--
-- Name: rol_usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_usuarios (
    id_rol integer NOT NULL,
    id_usuario integer NOT NULL
);


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id_session integer NOT NULL,
    fecha_ingreso timestamp(0) without time zone NOT NULL,
    fecha_cierre timestamp(0) without time zone NOT NULL,
    id_usuario integer NOT NULL,
    token_hash character(64) NOT NULL,
    motivo_cierre character varying(20),
    ip character varying(45),
    user_agent character varying(255)
);


--
-- Name: sessions_id_session_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sessions_id_session_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sessions_id_session_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sessions_id_session_seq OWNED BY public.sessions.id_session;


--
-- Name: tokens_recuperacion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tokens_recuperacion (
    id_token integer NOT NULL,
    id_usuario integer NOT NULL,
    token_hash character(64) NOT NULL,
    fecha_solicitud timestamp(0) without time zone NOT NULL,
    expira_en timestamp(0) without time zone NOT NULL,
    usado_en timestamp(0) without time zone,
    ip_solicitud character varying(45)
);


--
-- Name: tokens_recuperacion_id_token_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tokens_recuperacion_id_token_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tokens_recuperacion_id_token_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tokens_recuperacion_id_token_seq OWNED BY public.tokens_recuperacion.id_token;


--
-- Name: usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.usuarios (
    id_usuario integer NOT NULL,
    user_name character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    mail character varying(120) NOT NULL,
    session_active character(1) DEFAULT 'N'::bpchar NOT NULL,
    id_persona integer NOT NULL,
    status character(20) DEFAULT 'ACTIVO'::bpchar NOT NULL,
    intentos_fallidos smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT usuarios_session_active_valido CHECK ((session_active = ANY (ARRAY['S'::bpchar, 'N'::bpchar]))),
    CONSTRAINT usuarios_status_valido CHECK ((status = ANY (ARRAY['ACTIVO'::bpchar, 'BLOQUEADO'::bpchar])))
);


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.usuarios_id_usuario_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.usuarios_id_usuario_seq OWNED BY public.usuarios.id_usuario;


--
-- Name: auditoria id_auditoria; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria ALTER COLUMN id_auditoria SET DEFAULT nextval('public.auditoria_id_auditoria_seq'::regclass);


--
-- Name: intentos_login id_intento; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.intentos_login ALTER COLUMN id_intento SET DEFAULT nextval('public.intentos_login_id_intento_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: persona id_persona; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persona ALTER COLUMN id_persona SET DEFAULT nextval('public.persona_id_persona_seq'::regclass);


--
-- Name: rol id_rol; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol ALTER COLUMN id_rol SET DEFAULT nextval('public.rol_id_rol_seq'::regclass);


--
-- Name: rol_opciones id_opcion; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones ALTER COLUMN id_opcion SET DEFAULT nextval('public.rol_opciones_id_opcion_seq'::regclass);


--
-- Name: sessions id_session; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions ALTER COLUMN id_session SET DEFAULT nextval('public.sessions_id_session_seq'::regclass);


--
-- Name: tokens_recuperacion id_token; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion ALTER COLUMN id_token SET DEFAULT nextval('public.tokens_recuperacion_id_token_seq'::regclass);


--
-- Name: usuarios id_usuario; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios ALTER COLUMN id_usuario SET DEFAULT nextval('public.usuarios_id_usuario_seq'::regclass);


--
-- Name: auditoria auditoria_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria
    ADD CONSTRAINT auditoria_pkey PRIMARY KEY (id_auditoria);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: intentos_login intentos_login_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.intentos_login
    ADD CONSTRAINT intentos_login_pkey PRIMARY KEY (id_intento);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: persona persona_identificacion_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persona
    ADD CONSTRAINT persona_identificacion_unique UNIQUE (identificacion);


--
-- Name: persona persona_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persona
    ADD CONSTRAINT persona_pkey PRIMARY KEY (id_persona);


--
-- Name: rol_opciones rol_opciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones
    ADD CONSTRAINT rol_opciones_pkey PRIMARY KEY (id_opcion);


--
-- Name: rol_opciones rol_opciones_ruta_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_opciones
    ADD CONSTRAINT rol_opciones_ruta_unique UNIQUE (ruta);


--
-- Name: rol rol_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol
    ADD CONSTRAINT rol_pkey PRIMARY KEY (id_rol);


--
-- Name: rol rol_rol_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol
    ADD CONSTRAINT rol_rol_name_unique UNIQUE (rol_name);


--
-- Name: rol_rol_opciones rol_rol_opciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_pkey PRIMARY KEY (id_rol, id_opcion);


--
-- Name: rol_usuarios rol_usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_pkey PRIMARY KEY (id_rol, id_usuario);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id_session);


--
-- Name: sessions sessions_sin_solapamiento; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_sin_solapamiento EXCLUDE USING gist (id_usuario WITH =, tsrange(fecha_ingreso, fecha_cierre, '[)'::text) WITH &&);


--
-- Name: sessions sessions_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_token_hash_unique UNIQUE (token_hash);


--
-- Name: tokens_recuperacion tokens_recuperacion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_pkey PRIMARY KEY (id_token);


--
-- Name: tokens_recuperacion tokens_recuperacion_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_token_hash_unique UNIQUE (token_hash);


--
-- Name: usuarios usuarios_id_persona_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_id_persona_unique UNIQUE (id_persona);


--
-- Name: usuarios usuarios_mail_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_mail_unique UNIQUE (mail);


--
-- Name: usuarios usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_pkey PRIMARY KEY (id_usuario);


--
-- Name: auditoria_entidad_id_entidad_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_entidad_id_entidad_index ON public.auditoria USING btree (entidad, id_entidad);


--
-- Name: auditoria_fecha_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auditoria_fecha_index ON public.auditoria USING btree (fecha);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: intentos_login_fecha_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX intentos_login_fecha_index ON public.intentos_login USING btree (fecha);


--
-- Name: intentos_login_usuario_fecha_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX intentos_login_usuario_fecha_index ON public.intentos_login USING btree (id_usuario, fecha DESC);


--
-- Name: rol_usuarios_id_usuario_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rol_usuarios_id_usuario_index ON public.rol_usuarios USING btree (id_usuario);


--
-- Name: sessions_usuario_ingreso_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_usuario_ingreso_index ON public.sessions USING btree (id_usuario, fecha_ingreso DESC);


--
-- Name: tokens_recuperacion_id_usuario_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tokens_recuperacion_id_usuario_index ON public.tokens_recuperacion USING btree (id_usuario);


--
-- Name: usuarios_user_name_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX usuarios_user_name_unique ON public.usuarios USING btree (lower((user_name)::text));


--
-- Name: auditoria auditoria_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auditoria
    ADD CONSTRAINT auditoria_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario);


--
-- Name: intentos_login intentos_login_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.intentos_login
    ADD CONSTRAINT intentos_login_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario);


--
-- Name: rol_rol_opciones rol_rol_opciones_id_opcion_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_id_opcion_foreign FOREIGN KEY (id_opcion) REFERENCES public.rol_opciones(id_opcion);


--
-- Name: rol_rol_opciones rol_rol_opciones_id_rol_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_rol_opciones
    ADD CONSTRAINT rol_rol_opciones_id_rol_foreign FOREIGN KEY (id_rol) REFERENCES public.rol(id_rol);


--
-- Name: rol_usuarios rol_usuarios_id_rol_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_id_rol_foreign FOREIGN KEY (id_rol) REFERENCES public.rol(id_rol);


--
-- Name: rol_usuarios rol_usuarios_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_usuarios
    ADD CONSTRAINT rol_usuarios_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario);


--
-- Name: sessions sessions_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario);


--
-- Name: tokens_recuperacion tokens_recuperacion_id_usuario_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tokens_recuperacion
    ADD CONSTRAINT tokens_recuperacion_id_usuario_foreign FOREIGN KEY (id_usuario) REFERENCES public.usuarios(id_usuario);


--
-- Name: usuarios usuarios_id_persona_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_id_persona_foreign FOREIGN KEY (id_persona) REFERENCES public.persona(id_persona);


--
-- PostgreSQL database dump complete
--

\unrestrict sJyWez7RNdAmjt1ZhXemeJ5F6ZHHV8g1YmKEqYM8lZj5SOAL0OUIOZR9yEnjNng


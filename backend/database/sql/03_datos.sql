-- Datos de demostración: catálogos (roles y menú), usuarios, historial de sesiones
-- e intentos. Las contraseñas están guardadas como hash Argon2id; las credenciales
-- de prueba están en el README.
-- Generado después de `php artisan migrate:fresh --seed` con:
--   docker compose exec -T db pg_dump -U gestion --data-only --no-owner \
--     --exclude-table=cache --exclude-table=cache_locks gestion_usuarios
-- Se carga sobre el esquema de 01_esquema.sql.

--
-- PostgreSQL database dump
--

\restrict ko7iI7WpSfvmZ36nhe7HxCLnhoPtRrtx56ymGSsP7wnjmsaV4Y6bOnQWaoy14cN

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
-- Data for Name: persona; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.persona (id_persona, nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at, deleted_at) FROM stdin;
1	Gabriela Fernanda	Mora Andrade	0950471390	1988-07-19	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
2	Luis Alberto	Cedeño Vera	1310248567	1985-02-11	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
3	Juan Alberto	Piguave Loor	1203574901	1990-05-14	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
4	Juan Andrés	Piguave Lucas	1309876541	1993-08-22	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
5	Ana María	Zambrano Mora	0931010511	1995-03-09	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
6	María José	Pincay Tomalá	0923456781	1988-11-02	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
7	Carlos Andrés	Vera Mendoza	1712345679	1985-01-20	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
8	Rosa Elena	Macías de la Torre	1308765432	1991-04-12	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
9	Pedro Pablo	Quiñónez Bravo	0802345671	1987-09-30	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
10	Lucía Fernanda	Intriago Solórzano	1314567892	1996-06-18	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
11	Jorge Luis	Alcívar Chávez	1306543218	1983-12-05	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
12	Diana Carolina	Moreira Delgado	1309182736	1994-02-27	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
13	Andrés Felipe	Ponce Valencia	0912873465	1989-10-08	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
14	Verónica Patricia	Bermúdez Cevallos	1305647382	1982-07-23	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
15	Miguel Ángel	Santana Barcia	1312093847	1997-01-15	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
16	Paola Andrea	Muñoz Cedeño	1719283746	1992-09-04	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
17	Ricardo Xavier	Loor Zambrano	1307465829	1986-05-29	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
18	Karla Estefanía	Mero Anchundia	1310928374	1998-11-11	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
19	Fernando José	García Palma	0915243687	1981-03-17	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
20	Gloria Esperanza	Cantos Reyes	1302837465	1979-08-01	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
21	Daniel Sebastián	Villacís Ortiz	1720394857	1999-04-24	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
22	Mónica Alexandra	Vélez Arteaga	1304958372	1990-12-19	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
23	Héctor Iván	San Andrés Pico	1311029384	1984-06-07	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
24	Silvia Lorena	Tóala Plúas	1309283746	1993-10-13	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
25	Esteban Mauricio	Párraga Mieles	1306574839	1987-02-02	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
26	Natalia Belén	Espinoza Guerrero	0927364518	1995-07-30	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
27	Óscar Rodrigo	Sornoza	1303948576	1980-09-21	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
28	Valeria Sofía	de la Cruz Ibarra	1312876543	1996-03-03	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
\.


--
-- Data for Name: usuarios; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.usuarios (id_usuario, user_name, password, mail, session_active, id_persona, status, intentos_fallidos, created_at, updated_at, deleted_at) FROM stdin;
1	Admin2026	$argon2id$v=19$m=19456,t=2,p=1$THR0VU9pdFhPTkp6c1Q3cQ$wkspCEuK7SorAVrVEdSDAtSBKZNiTu7nxTuZ5a2PN/s	gmoraa@mail.com	N	1	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
2	Soporte2026	$argon2id$v=19$m=19456,t=2,p=1$cVlXMFFRcEVFL0UvZzZwUg$ciHrbqBTQ8YhX3J0n8drkGdX37Zmy1i4VRFrXea1SvI	lcedenov@mail.com	N	2	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
3	JPiguave01	$argon2id$v=19$m=19456,t=2,p=1$aXpIeENzdXZ2S3ZKaUZtdg$cBeV7V4fAafa8nCpWZ+yVyQOuti6d6AxZNgjFIClRBk	jpiguavel@mail.com	N	3	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
4	JPiguave02	$argon2id$v=19$m=19456,t=2,p=1$cS9YMFFOLjVadDV4LzZkLw$MuHfIxCHAan4fgMdh5olgrJP2jGPUUEQIsBoua5aM/c	jpiguavel1@mail.com	N	4	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
6	MPincay04	$argon2id$v=19$m=19456,t=2,p=1$cWMzeE5lM2tSQXpQak0vRA$MT62DgottyRGrh2kuE7iEdtB/uxp5rdv/lQp4ojVLVA	mpincayt@mail.com	N	6	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
7	CVera05	$argon2id$v=19$m=19456,t=2,p=1$ZmNPN29XMXY0elUzejJTMg$mzyg24NLYLxppmgGJeJJIhPWqv54RaCExAZxKChaiRo	cveram@mail.com	N	7	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
8	RMacias06	$argon2id$v=19$m=19456,t=2,p=1$UzBkMDVQanFicjhCYVNteA$eFapQba0mUE/43rfNp3B2HDV/vs/V0aRGu4OhFLmTiU	rmaciasd@mail.com	N	8	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
9	PQuinonez07	$argon2id$v=19$m=19456,t=2,p=1$WlhrUVp3RjJ6TEEzSU9QSg$mgRu2uRqQHGf8wmtpwdzs5mlo/hYVEqChF7H/z8NdVk	pquinonezb@mail.com	N	9	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
10	LIntriago08	$argon2id$v=19$m=19456,t=2,p=1$RHY3L3JKcnVGQkI1NHk5TA$zK+9B6d/1yWCnCKrA0+gLqGUFRCZZCPiWxwSr+wxdWQ	lintriagos@mail.com	N	10	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
11	JAlcivar09	$argon2id$v=19$m=19456,t=2,p=1$dVNHcnlGZ3RlRzJvQkFPdg$y+um0fjsYhjqOJZ59mLk2jx8UCGzHYa6XYcOz4Nbkwg	jalcivarc@mail.com	N	11	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
12	DMoreira10	$argon2id$v=19$m=19456,t=2,p=1$TTVyRmhEMnRNYndDLkpBaA$0WJ/3gcc8ex7G2lx1hpeV2J/yyOT6uHuoZJlsW1rWig	dmoreirad@mail.com	N	12	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
13	APonce11	$argon2id$v=19$m=19456,t=2,p=1$TS9qbnFGWi5CMVZXSGVsRw$BDMmj8N7BszAi71S2ldSmjbQfEnVqk5hStKJyk47eE4	aponcev@mail.com	N	13	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
14	VBermudez12	$argon2id$v=19$m=19456,t=2,p=1$akU3V2xzbFJTUVpzeXVzTw$eHAupy5+vd8bQq5Oh9sQ0Ga7HqP4dvPzZOo+Xs/hqGo	vbermudezc@mail.com	N	14	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
15	MSantana13	$argon2id$v=19$m=19456,t=2,p=1$dW45RlpiVzVibEdmdS5NYw$8bun19Ny7XH8RR0Y2MxxXEiSjwiHL4bak8/ZqDl37lQ	msantanab@mail.com	N	15	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
16	PMunoz14	$argon2id$v=19$m=19456,t=2,p=1$bFJtZVpkd1dmZEF6QXkvOQ$OE9RSU4eRUp6jr0KY3fMcPDXyrCxUA7ojDLiT6KS49k	pmunozc@mail.com	N	16	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
17	RLoor15	$argon2id$v=19$m=19456,t=2,p=1$TGVmSExkb3BvVk1nMktyMQ$G431G9F4CsxFYtjpIqt9qjxem77bWk4Z6w6GEBNGO3A	rloorz@mail.com	N	17	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
18	KMero16	$argon2id$v=19$m=19456,t=2,p=1$cFZ5aFAyNkRNNFg0ckVmQQ$AK1udNcVVXkXXpxJTjFmExTZ0DB2Pq7CJrqx/p/uq8U	kmeroa@mail.com	N	18	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
19	FGarcia17	$argon2id$v=19$m=19456,t=2,p=1$WndZLmhzRHJBQXJvM1VBMw$v0zScsgETR7I4H68kdlAqvTuTDZhwQEq/SfR5cVDGKU	fgarciap@mail.com	N	19	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
20	GCantos18	$argon2id$v=19$m=19456,t=2,p=1$UWVBMC85YXlUMjRiSmo4Tw$VdkW7/og0m+FVdy2fOLDKBvsRSFyqbh/NydBF+6MIIw	gcantosr@mail.com	N	20	ACTIVO              	0	2026-11-26 04:40:30	2026-11-26 04:40:30	\N
21	DVillacis19	$argon2id$v=19$m=19456,t=2,p=1$S203YTcueFV1MEdudjhaRQ$7rA5fpqks2RP6AIS7nEdf6SIncetXbzuRqjA3elMEdM	dvillaciso@mail.com	N	21	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
22	MVelez20	$argon2id$v=19$m=19456,t=2,p=1$TnpEY0NsUVBxRU9iYVY1MQ$lmpUyrW23KoNsu50zW5ZiGQ2hQ04avLs19aGIEvzZ6U	mveleza@mail.com	N	22	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
23	HSanAndres21	$argon2id$v=19$m=19456,t=2,p=1$OUFTRlFtcTc2M2dwaC9ENg$GcmpZV4+HdfBrW3c0Zn/TA44N8k/1JmpLBo6R4jH/Is	hsanandresp@mail.com	N	23	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
24	SToala22	$argon2id$v=19$m=19456,t=2,p=1$WU9DTGhUVFkySjdTR255dw$2y2/xxTNV0QkxMgCxk0shjAMCxZYRLWpOomQRyhKvSQ	stoalap@mail.com	N	24	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
25	EParraga23	$argon2id$v=19$m=19456,t=2,p=1$dFNYZlROLmJteTVpSUk0bQ$GbzNEYFEdWPrIec/JEQRXgOanE1k2rXhb980Do6eS7w	eparragam@mail.com	N	25	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
26	NEspinoza24	$argon2id$v=19$m=19456,t=2,p=1$cm05WXdESXhwSHNhaTdwMQ$ZpqynzgItLwZvxXkxos0T5i/a5I8NjjGezuSJAGcFxk	nespinozag@mail.com	N	26	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
27	OSornoza25	$argon2id$v=19$m=19456,t=2,p=1$VkRCVzdXUjJVRUtqMUwyRA$4ImEySyRA72FrUwohvXV1Natc7YzKg2tadu/U5+Vv8M	osornoza@mail.com	N	27	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
28	VdelaCruz26	$argon2id$v=19$m=19456,t=2,p=1$d1E2TUZ3eWZTVVVucVdyeg$pafN8GSRYwNcQ1wVLTjCzCvXU8Ud1naudeoz3FAF9AI	vdelacruzi@mail.com	N	28	ACTIVO              	0	2026-11-26 04:40:31	2026-11-26 04:40:31	\N
5	AZambrano03	$argon2id$v=19$m=19456,t=2,p=1$WFIzSUczSjNXLy4xRHQvWQ$ZO44qHrU0D+szXLXCz/fDjX0AfAfkwigsHYiP33X++s	azambranom@mail.com	N	5	BLOQUEADO           	3	2026-11-26 04:40:30	2026-11-26 04:40:31	\N
\.


--
-- Data for Name: auditoria; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.auditoria (id_auditoria, id_usuario, accion, entidad, id_entidad, datos, ip, fecha) FROM stdin;
1	\N	USUARIO_CREADO	usuarios	1	{"origen": "datos_demostracion", "despues": {"mail": "gmoraa@mail.com", "status": "ACTIVO", "nombres": "Gabriela Fernanda", "apellidos": "Mora Andrade", "user_name": "Admin2026", "identificacion": "0950471390", "fecha_nacimiento": "1988-07-19"}}	\N	2026-11-26 04:40:30
2	\N	USUARIO_CREADO	usuarios	2	{"origen": "datos_demostracion", "despues": {"mail": "lcedenov@mail.com", "status": "ACTIVO", "nombres": "Luis Alberto", "apellidos": "Cedeño Vera", "user_name": "Soporte2026", "identificacion": "1310248567", "fecha_nacimiento": "1985-02-11"}}	\N	2026-11-26 04:40:30
3	\N	USUARIO_CREADO	usuarios	3	{"origen": "datos_demostracion", "despues": {"mail": "jpiguavel@mail.com", "status": "ACTIVO", "nombres": "Juan Alberto", "apellidos": "Piguave Loor", "user_name": "JPiguave01", "identificacion": "1203574901", "fecha_nacimiento": "1990-05-14"}}	\N	2026-11-26 04:40:30
4	\N	USUARIO_CREADO	usuarios	4	{"origen": "datos_demostracion", "despues": {"mail": "jpiguavel1@mail.com", "status": "ACTIVO", "nombres": "Juan Andrés", "apellidos": "Piguave Lucas", "user_name": "JPiguave02", "identificacion": "1309876541", "fecha_nacimiento": "1993-08-22"}}	\N	2026-11-26 04:40:30
5	\N	USUARIO_CREADO	usuarios	5	{"origen": "datos_demostracion", "despues": {"mail": "azambranom@mail.com", "status": "ACTIVO", "nombres": "Ana María", "apellidos": "Zambrano Mora", "user_name": "AZambrano03", "identificacion": "0931010511", "fecha_nacimiento": "1995-03-09"}}	\N	2026-11-26 04:40:30
6	\N	USUARIO_CREADO	usuarios	6	{"origen": "datos_demostracion", "despues": {"mail": "mpincayt@mail.com", "status": "ACTIVO", "nombres": "María José", "apellidos": "Pincay Tomalá", "user_name": "MPincay04", "identificacion": "0923456781", "fecha_nacimiento": "1988-11-02"}}	\N	2026-11-26 04:40:30
7	\N	USUARIO_CREADO	usuarios	7	{"origen": "datos_demostracion", "despues": {"mail": "cveram@mail.com", "status": "ACTIVO", "nombres": "Carlos Andrés", "apellidos": "Vera Mendoza", "user_name": "CVera05", "identificacion": "1712345679", "fecha_nacimiento": "1985-01-20"}}	\N	2026-11-26 04:40:30
8	\N	USUARIO_CREADO	usuarios	8	{"origen": "datos_demostracion", "despues": {"mail": "rmaciasd@mail.com", "status": "ACTIVO", "nombres": "Rosa Elena", "apellidos": "Macías de la Torre", "user_name": "RMacias06", "identificacion": "1308765432", "fecha_nacimiento": "1991-04-12"}}	\N	2026-11-26 04:40:30
9	\N	USUARIO_CREADO	usuarios	9	{"origen": "datos_demostracion", "despues": {"mail": "pquinonezb@mail.com", "status": "ACTIVO", "nombres": "Pedro Pablo", "apellidos": "Quiñónez Bravo", "user_name": "PQuinonez07", "identificacion": "0802345671", "fecha_nacimiento": "1987-09-30"}}	\N	2026-11-26 04:40:30
10	\N	USUARIO_CREADO	usuarios	10	{"origen": "datos_demostracion", "despues": {"mail": "lintriagos@mail.com", "status": "ACTIVO", "nombres": "Lucía Fernanda", "apellidos": "Intriago Solórzano", "user_name": "LIntriago08", "identificacion": "1314567892", "fecha_nacimiento": "1996-06-18"}}	\N	2026-11-26 04:40:30
11	\N	USUARIO_CREADO	usuarios	11	{"origen": "datos_demostracion", "despues": {"mail": "jalcivarc@mail.com", "status": "ACTIVO", "nombres": "Jorge Luis", "apellidos": "Alcívar Chávez", "user_name": "JAlcivar09", "identificacion": "1306543218", "fecha_nacimiento": "1983-12-05"}}	\N	2026-11-26 04:40:30
12	\N	USUARIO_CREADO	usuarios	12	{"origen": "datos_demostracion", "despues": {"mail": "dmoreirad@mail.com", "status": "ACTIVO", "nombres": "Diana Carolina", "apellidos": "Moreira Delgado", "user_name": "DMoreira10", "identificacion": "1309182736", "fecha_nacimiento": "1994-02-27"}}	\N	2026-11-26 04:40:30
13	\N	USUARIO_CREADO	usuarios	13	{"origen": "datos_demostracion", "despues": {"mail": "aponcev@mail.com", "status": "ACTIVO", "nombres": "Andrés Felipe", "apellidos": "Ponce Valencia", "user_name": "APonce11", "identificacion": "0912873465", "fecha_nacimiento": "1989-10-08"}}	\N	2026-11-26 04:40:30
14	\N	USUARIO_CREADO	usuarios	14	{"origen": "datos_demostracion", "despues": {"mail": "vbermudezc@mail.com", "status": "ACTIVO", "nombres": "Verónica Patricia", "apellidos": "Bermúdez Cevallos", "user_name": "VBermudez12", "identificacion": "1305647382", "fecha_nacimiento": "1982-07-23"}}	\N	2026-11-26 04:40:30
15	\N	USUARIO_CREADO	usuarios	15	{"origen": "datos_demostracion", "despues": {"mail": "msantanab@mail.com", "status": "ACTIVO", "nombres": "Miguel Ángel", "apellidos": "Santana Barcia", "user_name": "MSantana13", "identificacion": "1312093847", "fecha_nacimiento": "1997-01-15"}}	\N	2026-11-26 04:40:30
16	\N	USUARIO_CREADO	usuarios	16	{"origen": "datos_demostracion", "despues": {"mail": "pmunozc@mail.com", "status": "ACTIVO", "nombres": "Paola Andrea", "apellidos": "Muñoz Cedeño", "user_name": "PMunoz14", "identificacion": "1719283746", "fecha_nacimiento": "1992-09-04"}}	\N	2026-11-26 04:40:30
17	\N	USUARIO_CREADO	usuarios	17	{"origen": "datos_demostracion", "despues": {"mail": "rloorz@mail.com", "status": "ACTIVO", "nombres": "Ricardo Xavier", "apellidos": "Loor Zambrano", "user_name": "RLoor15", "identificacion": "1307465829", "fecha_nacimiento": "1986-05-29"}}	\N	2026-11-26 04:40:30
18	\N	USUARIO_CREADO	usuarios	18	{"origen": "datos_demostracion", "despues": {"mail": "kmeroa@mail.com", "status": "ACTIVO", "nombres": "Karla Estefanía", "apellidos": "Mero Anchundia", "user_name": "KMero16", "identificacion": "1310928374", "fecha_nacimiento": "1998-11-11"}}	\N	2026-11-26 04:40:30
19	\N	USUARIO_CREADO	usuarios	19	{"origen": "datos_demostracion", "despues": {"mail": "fgarciap@mail.com", "status": "ACTIVO", "nombres": "Fernando José", "apellidos": "García Palma", "user_name": "FGarcia17", "identificacion": "0915243687", "fecha_nacimiento": "1981-03-17"}}	\N	2026-11-26 04:40:30
20	\N	USUARIO_CREADO	usuarios	20	{"origen": "datos_demostracion", "despues": {"mail": "gcantosr@mail.com", "status": "ACTIVO", "nombres": "Gloria Esperanza", "apellidos": "Cantos Reyes", "user_name": "GCantos18", "identificacion": "1302837465", "fecha_nacimiento": "1979-08-01"}}	\N	2026-11-26 04:40:30
21	\N	USUARIO_CREADO	usuarios	21	{"origen": "datos_demostracion", "despues": {"mail": "dvillaciso@mail.com", "status": "ACTIVO", "nombres": "Daniel Sebastián", "apellidos": "Villacís Ortiz", "user_name": "DVillacis19", "identificacion": "1720394857", "fecha_nacimiento": "1999-04-24"}}	\N	2026-11-26 04:40:31
22	\N	USUARIO_CREADO	usuarios	22	{"origen": "datos_demostracion", "despues": {"mail": "mveleza@mail.com", "status": "ACTIVO", "nombres": "Mónica Alexandra", "apellidos": "Vélez Arteaga", "user_name": "MVelez20", "identificacion": "1304958372", "fecha_nacimiento": "1990-12-19"}}	\N	2026-11-26 04:40:31
23	\N	USUARIO_CREADO	usuarios	23	{"origen": "datos_demostracion", "despues": {"mail": "hsanandresp@mail.com", "status": "ACTIVO", "nombres": "Héctor Iván", "apellidos": "San Andrés Pico", "user_name": "HSanAndres21", "identificacion": "1311029384", "fecha_nacimiento": "1984-06-07"}}	\N	2026-11-26 04:40:31
24	\N	USUARIO_CREADO	usuarios	24	{"origen": "datos_demostracion", "despues": {"mail": "stoalap@mail.com", "status": "ACTIVO", "nombres": "Silvia Lorena", "apellidos": "Tóala Plúas", "user_name": "SToala22", "identificacion": "1309283746", "fecha_nacimiento": "1993-10-13"}}	\N	2026-11-26 04:40:31
25	\N	USUARIO_CREADO	usuarios	25	{"origen": "datos_demostracion", "despues": {"mail": "eparragam@mail.com", "status": "ACTIVO", "nombres": "Esteban Mauricio", "apellidos": "Párraga Mieles", "user_name": "EParraga23", "identificacion": "1306574839", "fecha_nacimiento": "1987-02-02"}}	\N	2026-11-26 04:40:31
26	\N	USUARIO_CREADO	usuarios	26	{"origen": "datos_demostracion", "despues": {"mail": "nespinozag@mail.com", "status": "ACTIVO", "nombres": "Natalia Belén", "apellidos": "Espinoza Guerrero", "user_name": "NEspinoza24", "identificacion": "0927364518", "fecha_nacimiento": "1995-07-30"}}	\N	2026-11-26 04:40:31
27	\N	USUARIO_CREADO	usuarios	27	{"origen": "datos_demostracion", "despues": {"mail": "osornoza@mail.com", "status": "ACTIVO", "nombres": "Óscar Rodrigo", "apellidos": "Sornoza", "user_name": "OSornoza25", "identificacion": "1303948576", "fecha_nacimiento": "1980-09-21"}}	\N	2026-11-26 04:40:31
28	\N	USUARIO_CREADO	usuarios	28	{"origen": "datos_demostracion", "despues": {"mail": "vdelacruzi@mail.com", "status": "ACTIVO", "nombres": "Valeria Sofía", "apellidos": "de la Cruz Ibarra", "user_name": "VdelaCruz26", "identificacion": "1312876543", "fecha_nacimiento": "1996-03-03"}}	\N	2026-11-26 04:40:31
\.


--
-- Data for Name: intentos_login; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.intentos_login (id_intento, id_usuario, resultado, fecha, ip, user_agent) FROM stdin;
1	5	CREDENCIALES_INVALIDAS	2026-11-25 21:00:00	186.46.120.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
2	5	CREDENCIALES_INVALIDAS	2026-11-25 21:01:00	186.46.120.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
3	5	CREDENCIALES_INVALIDAS	2026-11-25 21:02:00	186.46.120.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
4	1	EXITOSO	2026-11-13 21:17:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
5	1	EXITOSO	2026-11-16 12:04:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
6	1	EXITOSO	2026-11-17 12:29:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
7	1	EXITOSO	2026-11-18 16:33:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
8	1	EXITOSO	2026-11-19 19:04:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
9	1	EXITOSO	2026-11-20 16:19:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
10	1	EXITOSO	2026-11-21 15:05:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
11	1	EXITOSO	2026-11-22 17:16:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
12	1	EXITOSO	2026-11-25 12:21:00	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
13	2	EXITOSO	2026-11-12 23:21:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
14	2	EXITOSO	2026-11-14 14:44:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
15	2	CREDENCIALES_INVALIDAS	2026-11-15 12:49:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
16	2	EXITOSO	2026-11-15 12:51:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
17	2	EXITOSO	2026-11-16 22:04:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
18	2	EXITOSO	2026-11-18 14:39:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
19	2	CREDENCIALES_INVALIDAS	2026-11-19 18:18:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
20	2	EXITOSO	2026-11-19 18:20:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
21	2	EXITOSO	2026-11-20 20:56:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
22	2	EXITOSO	2026-11-21 17:17:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
23	2	EXITOSO	2026-11-22 16:41:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
24	2	EXITOSO	2026-11-24 13:55:00	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
25	3	EXITOSO	2026-11-12 15:03:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
26	3	EXITOSO	2026-11-14 12:42:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
27	3	EXITOSO	2026-11-15 16:18:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
28	3	CREDENCIALES_INVALIDAS	2026-11-16 15:34:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
29	3	EXITOSO	2026-11-16 15:36:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
30	3	EXITOSO	2026-11-18 21:08:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
31	3	CREDENCIALES_INVALIDAS	2026-11-21 15:04:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
32	3	EXITOSO	2026-11-21 15:06:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
33	3	EXITOSO	2026-11-23 18:05:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
34	3	EXITOSO	2026-11-24 16:52:00	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
35	4	CREDENCIALES_INVALIDAS	2026-11-12 18:28:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
36	4	EXITOSO	2026-11-12 18:30:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
37	4	EXITOSO	2026-11-15 16:54:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
38	4	CREDENCIALES_INVALIDAS	2026-11-16 17:19:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
39	4	EXITOSO	2026-11-16 17:21:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
40	4	EXITOSO	2026-11-18 17:37:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
41	4	EXITOSO	2026-11-21 18:13:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
42	4	EXITOSO	2026-11-24 12:32:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
43	4	EXITOSO	2026-11-25 23:21:00	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
44	5	EXITOSO	2026-11-13 18:08:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
45	5	EXITOSO	2026-11-14 21:54:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
46	5	EXITOSO	2026-11-16 15:50:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
47	5	EXITOSO	2026-11-19 13:55:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
48	5	EXITOSO	2026-11-20 13:13:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
49	5	EXITOSO	2026-11-22 20:43:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
50	5	EXITOSO	2026-11-23 20:19:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
51	5	CREDENCIALES_INVALIDAS	2026-11-24 22:28:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
52	5	EXITOSO	2026-11-24 22:30:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
53	5	EXITOSO	2026-11-25 23:39:00	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
54	6	EXITOSO	2026-11-12 12:36:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
55	6	EXITOSO	2026-11-15 20:49:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
56	6	EXITOSO	2026-11-16 23:57:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
57	6	CREDENCIALES_INVALIDAS	2026-11-17 23:23:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
58	6	EXITOSO	2026-11-17 23:25:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
59	6	EXITOSO	2026-11-18 23:39:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
60	6	EXITOSO	2026-11-19 17:50:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
61	6	EXITOSO	2026-11-20 22:20:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
62	6	EXITOSO	2026-11-22 12:45:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
63	6	EXITOSO	2026-11-24 22:21:00	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
64	7	EXITOSO	2026-11-13 15:50:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
65	7	EXITOSO	2026-11-14 14:32:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
66	7	EXITOSO	2026-11-15 16:58:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
67	7	EXITOSO	2026-11-16 16:23:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
68	7	EXITOSO	2026-11-17 16:38:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
69	7	EXITOSO	2026-11-18 14:08:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
70	7	EXITOSO	2026-11-19 21:13:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
71	7	EXITOSO	2026-11-20 16:35:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
72	7	EXITOSO	2026-11-21 22:30:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
73	7	EXITOSO	2026-11-23 22:25:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
74	7	EXITOSO	2026-11-25 17:14:00	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
75	8	CREDENCIALES_INVALIDAS	2026-11-12 14:35:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
76	8	EXITOSO	2026-11-12 14:37:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
77	8	EXITOSO	2026-11-13 23:13:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
78	8	CREDENCIALES_INVALIDAS	2026-11-16 17:46:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
79	8	EXITOSO	2026-11-16 17:48:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
80	8	EXITOSO	2026-11-18 15:55:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
81	8	EXITOSO	2026-11-19 16:20:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
82	8	CREDENCIALES_INVALIDAS	2026-11-20 18:23:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
83	8	EXITOSO	2026-11-20 18:25:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
84	8	CREDENCIALES_INVALIDAS	2026-11-21 12:48:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
85	8	EXITOSO	2026-11-21 12:50:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
86	8	EXITOSO	2026-11-24 12:07:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
87	8	CREDENCIALES_INVALIDAS	2026-11-25 20:53:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
88	8	EXITOSO	2026-11-25 20:55:00	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
89	9	EXITOSO	2026-11-12 21:31:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
90	9	EXITOSO	2026-11-13 14:33:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
91	9	EXITOSO	2026-11-15 23:18:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
92	9	CREDENCIALES_INVALIDAS	2026-11-19 22:58:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
93	9	EXITOSO	2026-11-19 23:00:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
94	9	EXITOSO	2026-11-20 14:44:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
95	9	EXITOSO	2026-11-22 21:41:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
96	9	CREDENCIALES_INVALIDAS	2026-11-24 21:26:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
97	9	EXITOSO	2026-11-24 21:28:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
98	9	EXITOSO	2026-11-25 19:32:00	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
99	10	EXITOSO	2026-11-13 20:02:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
100	10	EXITOSO	2026-11-14 20:53:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
101	10	EXITOSO	2026-11-15 16:07:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
102	10	EXITOSO	2026-11-16 15:38:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
103	10	EXITOSO	2026-11-17 17:29:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
104	10	EXITOSO	2026-11-18 21:52:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
105	10	EXITOSO	2026-11-20 15:40:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
106	10	EXITOSO	2026-11-21 17:03:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
107	10	CREDENCIALES_INVALIDAS	2026-11-22 14:47:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
108	10	EXITOSO	2026-11-22 14:49:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
109	10	EXITOSO	2026-11-23 23:02:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
110	10	EXITOSO	2026-11-24 21:51:00	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
111	11	CREDENCIALES_INVALIDAS	2026-11-12 23:51:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
112	11	EXITOSO	2026-11-12 23:53:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
113	11	CREDENCIALES_INVALIDAS	2026-11-13 13:13:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
114	11	EXITOSO	2026-11-13 13:15:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
115	11	EXITOSO	2026-11-16 18:28:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
116	11	EXITOSO	2026-11-18 23:50:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
117	11	EXITOSO	2026-11-19 19:05:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
118	11	CREDENCIALES_INVALIDAS	2026-11-21 18:28:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
119	11	EXITOSO	2026-11-21 18:30:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
120	11	CREDENCIALES_INVALIDAS	2026-11-22 23:07:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
121	11	EXITOSO	2026-11-22 23:09:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
122	11	CREDENCIALES_INVALIDAS	2026-11-23 17:34:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
123	11	EXITOSO	2026-11-23 17:36:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
124	11	EXITOSO	2026-11-24 19:43:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
125	11	CREDENCIALES_INVALIDAS	2026-11-25 23:22:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
126	11	EXITOSO	2026-11-25 23:24:00	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
127	12	EXITOSO	2026-11-17 14:58:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
128	12	EXITOSO	2026-11-18 13:13:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
129	12	EXITOSO	2026-11-19 19:41:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
130	12	EXITOSO	2026-11-20 22:30:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
131	12	EXITOSO	2026-11-21 16:47:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
132	12	EXITOSO	2026-11-22 15:24:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
133	12	EXITOSO	2026-11-23 13:19:00	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
134	13	EXITOSO	2026-11-12 16:58:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
135	13	EXITOSO	2026-11-13 20:06:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
136	13	EXITOSO	2026-11-14 12:22:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
137	13	EXITOSO	2026-11-18 12:14:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
138	13	EXITOSO	2026-11-19 16:13:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
139	13	EXITOSO	2026-11-20 17:39:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
140	13	EXITOSO	2026-11-21 18:28:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
141	13	EXITOSO	2026-11-22 16:39:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
142	13	EXITOSO	2026-11-24 23:49:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
143	13	EXITOSO	2026-11-25 19:13:00	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
144	14	EXITOSO	2026-11-12 18:21:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
145	14	EXITOSO	2026-11-13 18:10:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
146	14	CREDENCIALES_INVALIDAS	2026-11-15 21:45:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
147	14	EXITOSO	2026-11-15 21:47:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
148	14	CREDENCIALES_INVALIDAS	2026-11-16 13:36:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
149	14	EXITOSO	2026-11-16 13:38:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
150	14	EXITOSO	2026-11-17 16:41:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
151	14	EXITOSO	2026-11-18 16:36:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
152	14	EXITOSO	2026-11-20 20:56:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
153	14	EXITOSO	2026-11-21 21:47:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
154	14	CREDENCIALES_INVALIDAS	2026-11-23 14:25:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
155	14	EXITOSO	2026-11-23 14:27:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
156	14	EXITOSO	2026-11-24 22:54:00	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
157	15	EXITOSO	2026-11-12 14:53:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
158	15	EXITOSO	2026-11-15 13:52:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
159	15	CREDENCIALES_INVALIDAS	2026-11-20 23:48:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
160	15	EXITOSO	2026-11-20 23:50:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
161	15	EXITOSO	2026-11-21 12:54:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
162	15	EXITOSO	2026-11-23 15:10:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
163	15	EXITOSO	2026-11-24 12:35:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
164	15	EXITOSO	2026-11-25 18:12:00	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
165	16	EXITOSO	2026-11-13 16:25:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
166	16	EXITOSO	2026-11-15 22:11:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
167	16	EXITOSO	2026-11-16 14:40:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
168	16	CREDENCIALES_INVALIDAS	2026-11-21 21:27:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
169	16	EXITOSO	2026-11-21 21:29:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
170	16	EXITOSO	2026-11-22 21:02:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
171	16	CREDENCIALES_INVALIDAS	2026-11-23 18:21:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
172	16	EXITOSO	2026-11-23 18:23:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
173	16	EXITOSO	2026-11-24 15:38:00	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
174	17	EXITOSO	2026-11-16 19:56:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
175	17	EXITOSO	2026-11-17 14:11:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
176	17	CREDENCIALES_INVALIDAS	2026-11-19 20:40:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
177	17	EXITOSO	2026-11-19 20:42:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
178	17	EXITOSO	2026-11-23 17:04:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
179	17	EXITOSO	2026-11-25 23:48:00	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
180	18	EXITOSO	2026-11-16 15:41:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
181	18	CREDENCIALES_INVALIDAS	2026-11-17 22:04:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
182	18	EXITOSO	2026-11-17 22:06:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
183	18	EXITOSO	2026-11-18 16:51:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
184	18	EXITOSO	2026-11-19 20:34:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
185	18	EXITOSO	2026-11-22 18:13:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
186	18	EXITOSO	2026-11-24 16:58:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
187	18	EXITOSO	2026-11-25 23:40:00	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
188	19	EXITOSO	2026-11-13 17:42:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
189	19	EXITOSO	2026-11-14 13:12:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
190	19	EXITOSO	2026-11-17 18:33:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
191	19	EXITOSO	2026-11-20 19:22:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
192	19	EXITOSO	2026-11-21 22:55:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
193	19	EXITOSO	2026-11-22 16:22:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
194	19	EXITOSO	2026-11-24 14:24:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
195	19	EXITOSO	2026-11-25 14:34:00	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
196	20	EXITOSO	2026-11-12 16:51:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
197	20	EXITOSO	2026-11-13 20:12:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
198	20	EXITOSO	2026-11-14 17:43:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
199	20	CREDENCIALES_INVALIDAS	2026-11-15 16:59:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
200	20	EXITOSO	2026-11-15 17:01:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
201	20	EXITOSO	2026-11-18 17:51:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
202	20	EXITOSO	2026-11-19 13:05:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
203	20	CREDENCIALES_INVALIDAS	2026-11-20 19:42:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
204	20	EXITOSO	2026-11-20 19:44:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
205	20	CREDENCIALES_INVALIDAS	2026-11-21 14:55:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
206	20	EXITOSO	2026-11-21 14:57:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
207	20	EXITOSO	2026-11-22 12:10:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
208	20	EXITOSO	2026-11-23 21:00:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
209	20	CREDENCIALES_INVALIDAS	2026-11-24 23:43:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
210	20	EXITOSO	2026-11-24 23:45:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
211	20	CREDENCIALES_INVALIDAS	2026-11-25 12:18:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
212	20	EXITOSO	2026-11-25 12:20:00	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
213	21	EXITOSO	2026-11-12 18:39:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
214	21	EXITOSO	2026-11-15 21:04:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
215	21	EXITOSO	2026-11-16 16:26:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
216	21	EXITOSO	2026-11-17 19:56:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
217	21	EXITOSO	2026-11-18 20:26:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
218	21	EXITOSO	2026-11-20 14:28:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
219	21	EXITOSO	2026-11-24 20:03:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
220	21	EXITOSO	2026-11-25 18:02:00	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
221	22	EXITOSO	2026-11-12 22:13:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
222	22	CREDENCIALES_INVALIDAS	2026-11-13 19:21:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
223	22	EXITOSO	2026-11-13 19:23:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
224	22	EXITOSO	2026-11-14 17:17:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
225	22	EXITOSO	2026-11-15 14:37:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
226	22	EXITOSO	2026-11-16 21:01:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
227	22	EXITOSO	2026-11-17 12:54:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
228	22	EXITOSO	2026-11-20 18:10:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
229	22	EXITOSO	2026-11-21 22:08:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
230	22	CREDENCIALES_INVALIDAS	2026-11-23 19:16:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
231	22	EXITOSO	2026-11-23 19:18:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
232	22	CREDENCIALES_INVALIDAS	2026-11-24 18:33:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
233	22	EXITOSO	2026-11-24 18:35:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
234	22	EXITOSO	2026-11-25 21:43:00	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
235	23	EXITOSO	2026-11-12 17:19:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
236	23	EXITOSO	2026-11-14 15:37:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
237	23	EXITOSO	2026-11-15 18:05:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
238	23	EXITOSO	2026-11-16 14:56:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
239	23	CREDENCIALES_INVALIDAS	2026-11-19 18:21:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
240	23	EXITOSO	2026-11-19 18:23:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
241	23	EXITOSO	2026-11-20 15:39:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
242	23	EXITOSO	2026-11-22 15:11:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
243	23	EXITOSO	2026-11-23 19:31:00	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
244	24	EXITOSO	2026-11-12 13:48:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
245	24	EXITOSO	2026-11-13 17:35:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
246	24	EXITOSO	2026-11-14 23:39:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
247	24	CREDENCIALES_INVALIDAS	2026-11-16 13:26:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
248	24	EXITOSO	2026-11-16 13:28:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
249	24	EXITOSO	2026-11-18 16:12:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
250	24	EXITOSO	2026-11-22 18:28:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
251	24	EXITOSO	2026-11-25 15:18:00	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
252	25	EXITOSO	2026-11-12 23:14:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
253	25	CREDENCIALES_INVALIDAS	2026-11-14 23:29:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
254	25	EXITOSO	2026-11-14 23:31:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
255	25	EXITOSO	2026-11-15 16:41:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
256	25	CREDENCIALES_INVALIDAS	2026-11-16 20:15:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
257	25	EXITOSO	2026-11-16 20:17:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
258	25	CREDENCIALES_INVALIDAS	2026-11-20 15:55:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
259	25	EXITOSO	2026-11-20 15:57:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
260	25	EXITOSO	2026-11-21 20:19:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
261	25	CREDENCIALES_INVALIDAS	2026-11-24 13:16:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
262	25	EXITOSO	2026-11-24 13:18:00	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
263	26	EXITOSO	2026-11-13 22:55:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
264	26	EXITOSO	2026-11-15 23:41:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
265	26	EXITOSO	2026-11-16 21:22:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
266	26	EXITOSO	2026-11-17 23:58:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
267	26	EXITOSO	2026-11-18 15:22:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
268	26	CREDENCIALES_INVALIDAS	2026-11-19 15:56:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
269	26	EXITOSO	2026-11-19 15:58:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
270	26	CREDENCIALES_INVALIDAS	2026-11-21 12:19:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
271	26	EXITOSO	2026-11-21 12:21:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
272	26	EXITOSO	2026-11-23 13:06:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
273	26	EXITOSO	2026-11-24 14:29:00	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
274	27	EXITOSO	2026-11-12 14:39:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
275	27	EXITOSO	2026-11-14 17:03:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
276	27	EXITOSO	2026-11-15 19:56:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
277	27	EXITOSO	2026-11-16 12:36:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
278	27	EXITOSO	2026-11-17 14:09:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
279	27	EXITOSO	2026-11-18 12:12:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
280	27	CREDENCIALES_INVALIDAS	2026-11-19 20:25:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
281	27	EXITOSO	2026-11-19 20:27:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
282	27	EXITOSO	2026-11-20 14:30:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
283	27	EXITOSO	2026-11-22 17:21:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
284	27	EXITOSO	2026-11-23 17:46:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
285	27	EXITOSO	2026-11-25 18:59:00	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
286	28	EXITOSO	2026-11-13 20:28:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
287	28	EXITOSO	2026-11-15 21:39:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
288	28	EXITOSO	2026-11-16 20:09:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
289	28	EXITOSO	2026-11-18 14:00:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
290	28	EXITOSO	2026-11-20 23:11:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
291	28	EXITOSO	2026-11-22 20:41:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
292	28	EXITOSO	2026-11-24 14:06:00	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
293	\N	CREDENCIALES_INVALIDAS	2026-11-24 04:33:31	45.188.33.11	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
294	\N	CREDENCIALES_INVALIDAS	2026-11-22 04:26:31	45.188.33.12	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
295	\N	CREDENCIALES_INVALIDAS	2026-11-20 04:19:31	45.188.33.13	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
296	\N	CREDENCIALES_INVALIDAS	2026-11-18 04:12:31	45.188.33.14	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
297	\N	CREDENCIALES_INVALIDAS	2026-11-16 04:05:31	45.188.33.15	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
298	\N	CREDENCIALES_INVALIDAS	2026-11-14 03:58:31	45.188.33.16	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000001_create_cache_table	1
2	2026_11_25_000100_crear_tabla_persona	1
3	2026_11_25_000200_crear_tabla_usuarios	1
4	2026_11_25_000300_crear_tablas_de_roles_y_opciones	1
5	2026_11_25_000400_crear_tabla_sessions	1
6	2026_11_25_000500_crear_tabla_auditoria	1
7	2026_11_25_000600_crear_tabla_intentos_login	1
8	2026_11_25_000700_crear_tabla_tokens_recuperacion	1
9	2026_11_25_000800_crear_funcion_generar_correo_unico	1
\.


--
-- Data for Name: rol; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.rol (id_rol, rol_name) FROM stdin;
1	ADMINISTRADOR
2	USUARIO
\.


--
-- Data for Name: rol_opciones; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.rol_opciones (id_opcion, nombre_opcion, ruta, icono, orden) FROM stdin;
1	Inicio	/inicio	house	10
2	Dashboard	/dashboard	layout-dashboard	20
3	Usuarios	/usuarios	users	30
4	Carga masiva	/carga-masiva	upload	40
5	Mis datos	/mis-datos	user-round	50
\.


--
-- Data for Name: rol_rol_opciones; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.rol_rol_opciones (id_rol, id_opcion) FROM stdin;
1	1
2	1
1	2
1	3
1	4
2	5
\.


--
-- Data for Name: rol_usuarios; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.rol_usuarios (id_rol, id_usuario) FROM stdin;
1	1
1	2
2	3
2	4
2	5
2	6
2	7
2	8
2	9
2	10
2	11
2	12
2	13
2	14
2	15
2	16
2	17
2	18
2	19
2	20
2	21
2	22
2	23
2	24
2	25
2	26
2	27
2	28
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.sessions (id_session, fecha_ingreso, fecha_cierre, id_usuario, token_hash, motivo_cierre, ip, user_agent) FROM stdin;
1	2026-11-13 21:17:00	2026-11-13 22:31:00	1	b9b11551d8a895873111a4bac4069650a1f0484fc769ba7d33d36f878abded8d	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
2	2026-11-16 12:04:00	2026-11-16 13:01:00	1	e3af783b1b2e17a4f5d48ddf1d647d8020721cec7c65ad8556fa2599c4b041ac	EXPIRADA	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
3	2026-11-17 12:29:00	2026-11-17 13:13:00	1	177715d7161c40f65087fd1b0eeb9174507e2c4af4d6939ff1c0447e01987787	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
4	2026-11-18 16:33:00	2026-11-18 16:40:00	1	747e781bb0812f82b24ac7f195d707ea12bc00e409e1676362b4d5a88ed19e78	EXPIRADA	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
5	2026-11-19 19:04:00	2026-11-19 20:17:00	1	070619f4326916312389dc4d37cfbf6a10975cd38b0e1ad03f8daa3fa16e51c8	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
6	2026-11-20 16:19:00	2026-11-20 17:43:00	1	f25865fad7a7ea6ec7cc98a54a386ae7ba52bc257c259dc73b68e7d8a73fb801	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
7	2026-11-21 15:05:00	2026-11-21 15:46:00	1	c138a131fea35880427f1adc6717e567430eef1038dfc43a0e52c05082253559	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
8	2026-11-22 17:16:00	2026-11-22 18:06:00	1	639768e5d94eab8fde236ab01d766097d999b2f9f7490060ac703444b0c00dea	LOGOUT	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
9	2026-11-25 12:21:00	2026-11-25 13:27:00	1	f865860c947461ddafd8dcd6dec5db5b6da6689dfe18957589e966a3d343c520	EXPIRADA	186.46.116.177	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
10	2026-11-12 23:21:00	2026-11-13 00:44:00	2	1e378c70f0b7f8c51244d60093fe2bdc619f9bcd50e6976bdf687289415dc98a	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
11	2026-11-14 14:44:00	2026-11-14 16:12:00	2	1eb9e483c7b1f5b8a24ad74d3c1bffba749e53f5a24a0305ddc293179d38917b	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
12	2026-11-15 12:51:00	2026-11-15 14:02:00	2	a92f93c1571a2b723b640d05eeec30d6f46cdacd7c947a89318f088693897c52	EXPIRADA	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
13	2026-11-16 22:04:00	2026-11-16 22:48:00	2	22ae0c1b2303451bc815df76f7e944435aaa48780758287bc5fdd082bf1ccee7	EXPIRADA	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
14	2026-11-18 14:39:00	2026-11-18 15:00:00	2	7ec4650c996d5bd883801f13f891d8eb499641a59d0b07f2b2bb98dd9a548d29	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
15	2026-11-19 18:20:00	2026-11-19 19:01:00	2	103481b39d87a7b32d62b8419b2aff31b04fddb07cc41c4c0255f1e505d181be	EXPIRADA	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
16	2026-11-20 20:56:00	2026-11-20 21:49:00	2	82ee735b70ec2b184b64d55f21aeab83e395af820741c186e635824ed312acfd	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
17	2026-11-21 17:17:00	2026-11-21 17:37:00	2	b4b92c835d68885a7637114bfbb9ca17645a1bc66b1bd49e3112931765f73646	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
18	2026-11-22 16:41:00	2026-11-22 16:57:00	2	0b99f287eee0283d8ba0e8a8d6e6b6af445520f816235d9b0618c66e1cf12a7f	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
19	2026-11-24 13:55:00	2026-11-24 15:25:00	2	421fb37d92d6d8e23ed92c56d3ce9611219f137fee3394a89a3fffeab8701c1c	LOGOUT	186.46.163.46	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
20	2026-11-12 15:03:00	2026-11-12 15:32:00	3	e98b2da8f34dee8f1183b996cadc8c74271e95c0b7f437e2b45d9f28fc9a461f	LOGOUT	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
21	2026-11-14 12:42:00	2026-11-14 12:51:00	3	89c7d04c5b2e1aca5953fd0c4b6cd82c201f1dc7553db57d292449683757d396	EXPIRADA	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
22	2026-11-15 16:18:00	2026-11-15 17:01:00	3	6059bbe1358b6d68f95c9d0856e10a3e0b9024a23b8ccaac19c98b3ce1cdd725	LOGOUT	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
23	2026-11-16 15:36:00	2026-11-16 16:43:00	3	e07736df7db0f09f4ddf6bfae44bc90ede1c1b728473cd7477dbe288d7a9a680	LOGOUT	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
24	2026-11-18 21:08:00	2026-11-18 21:26:00	3	f4d4482055377195090518c81b057828c15fe66c586c79be52dcb6e68c28ce94	EXPIRADA	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
25	2026-11-21 15:06:00	2026-11-21 15:43:00	3	92937f6ca91bd501d0179de1fec63b248743cfeeff10033eaae683765f2ebeac	LOGOUT	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
26	2026-11-23 18:05:00	2026-11-23 18:19:00	3	35395c59357ebc77d052658378b68035921a380506ff0f44aef5cae82bd342af	LOGOUT	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
27	2026-11-24 16:52:00	2026-11-24 18:01:00	3	df8c020d9751739cba9037d287db459ffb8af186850ed7c95a3de0a15e203918	EXPIRADA	186.46.173.212	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
28	2026-11-12 18:30:00	2026-11-12 18:50:00	4	d78e5f71b54f51ad1a2cd2a4e7e546e77fd3e2ce6db2bec84ea90e0be366b680	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
29	2026-11-15 16:54:00	2026-11-15 18:04:00	4	18b1dd0298403c6307a797ffa7b93163747a6b8347f430e4848a886467e060d6	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
30	2026-11-16 17:21:00	2026-11-16 18:38:00	4	2d4d04854f6cd3df9d3b734d88608868df4542593c3a28d0edfe3c425b498728	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
31	2026-11-18 17:37:00	2026-11-18 17:52:00	4	c6b72698e9a81816c70f657324e1085b0547b785351a1a06876250a012992e8d	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
32	2026-11-21 18:13:00	2026-11-21 19:10:00	4	e686a335193a932ead16eb11d46e658d567dca1623070ae58cb3d3e979cdcd2f	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
33	2026-11-24 12:32:00	2026-11-24 13:34:00	4	cf9649ddc2f769f4a1d12e5c559f7d822b8abaa44d930be3fcedf1d9e240f40b	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
34	2026-11-25 23:21:00	2026-11-26 00:22:00	4	94db73e0e6e4400df241818de6e30e736ac7022862f96625b896ccbd7d6d5255	LOGOUT	186.46.224.231	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
35	2026-11-13 18:08:00	2026-11-13 19:25:00	5	25fc50d3050743159454c1be712ea40d23868fec53c741df8a1bb097dd5a7d4a	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
36	2026-11-14 21:54:00	2026-11-14 22:29:00	5	42fee23de45ad683dd5d6ef31f78d06c5f17963d74599f9f2568ac1f4ba011a9	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
37	2026-11-16 15:50:00	2026-11-16 17:00:00	5	025e1fd3ea448f2b6828240c1c035c0233fb7307dbd127b3dc4931ec20d5b1a6	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
38	2026-11-19 13:55:00	2026-11-19 14:16:00	5	eac92aefc3600924b879e6a703e2524eba5ae9925016f40d593ea0fe77e363f6	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
39	2026-11-20 13:13:00	2026-11-20 13:47:00	5	8f23170b43fdc8f1476692c22b3d4cd52592e2d7092a1e3923a9746d38abe179	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
40	2026-11-22 20:43:00	2026-11-22 21:55:00	5	9df4c1b09a4b3fa7918de511ddd87246408033c30b1c0ca253a01e0e92b7ecd1	EXPIRADA	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
41	2026-11-23 20:19:00	2026-11-23 21:33:00	5	42f20c2dab8832b9f64a8d3077837bab1a4a91cdddeab9ce26b0c2d72dd5955f	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
42	2026-11-24 22:30:00	2026-11-24 23:23:00	5	8b0e4acded2f6d011af261687f76fc4949680b64391f7edc9c034c2198e7ad4c	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
43	2026-11-25 23:39:00	2026-11-25 23:58:00	5	3b0065aa40acf0edbf376ce4c21d2477b63f26c5edcb8d495c58b7a99b6ad8b1	LOGOUT	186.46.102.17	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
44	2026-11-12 12:36:00	2026-11-12 12:42:00	6	724ede8528590bef3ee98a9d3b47ce76f80c8ef02c82a2880fa21b8010034831	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
45	2026-11-15 20:49:00	2026-11-15 21:21:00	6	8ce4bbdf41ef497a9e0e6fced1e2e6fc0cf9fe6c9c618d3ae10afa0996b84b04	EXPIRADA	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
46	2026-11-16 23:57:00	2026-11-17 00:07:00	6	63cebd685e1b522e2be9a99c69dba6d7c0b5de97357c7311f0f1ddc6ed0a1906	EXPIRADA	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
47	2026-11-17 23:25:00	2026-11-18 00:28:00	6	58831a6d1daa80f9eb53a0f26ffcb7744b72521fd75e511273dde7c0d1167577	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
48	2026-11-18 23:39:00	2026-11-19 00:39:00	6	c231ebf859ffc4d39a713ae01c85a757184638fd2c8c19b568540fa7b419a97f	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
49	2026-11-19 17:50:00	2026-11-19 18:47:00	6	0b8d7b8e96829f1cb569c8845d01ac6c6ba24e9b0ab759bc9ce7cea8f31a32de	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
50	2026-11-20 22:20:00	2026-11-20 23:42:00	6	d97379f45fe043bae90110aec47353c55596b3183b4286551fdb220659fc7691	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
51	2026-11-22 12:45:00	2026-11-22 13:14:00	6	b600e343577d46f1bf424b25c8528469962da5337ac0da16e65c5f0ef4d48257	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
52	2026-11-24 22:21:00	2026-11-24 23:29:00	6	d439fda6c41558566db72ec9f1b3d87a8e59b352ac317425ab3f745bf10a5f03	LOGOUT	186.46.19.139	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
53	2026-11-13 15:50:00	2026-11-13 17:10:00	7	84c5cb679f241d562e4be94a983a8d8d3374d75c03ea7636f5fcbffbe2658e89	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
54	2026-11-14 14:32:00	2026-11-14 15:38:00	7	d2e4668c36d9d8bd8cacb433220ee822edb2c1a0c2036facd519e24f8be55a81	EXPIRADA	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
55	2026-11-15 16:58:00	2026-11-15 18:21:00	7	0759bc563a525df58df2149e9f93321a4de2f99f0ae6232aade63bf342a73033	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
56	2026-11-16 16:23:00	2026-11-16 16:47:00	7	c4c12268ed0b3f7f33c0a7c7213bcacaac525c70dd068ebb7026a50861105be9	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
57	2026-11-17 16:38:00	2026-11-17 18:07:00	7	520bc7c42e22ec603e03158256b57a6b395151ab9bf4673be000a2a4a70e6bd9	EXPIRADA	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
58	2026-11-18 14:08:00	2026-11-18 14:34:00	7	03ea13072ef0ca6022db5696acd64d7137495904b73208ec498eb812d7ea97c9	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
59	2026-11-19 21:13:00	2026-11-19 22:29:00	7	eea4f9c0bfe0925083b370bad7a4e6e29e3ee97f8be37ead4b05ce7ba9ce53c8	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
60	2026-11-20 16:35:00	2026-11-20 17:07:00	7	07395ab4bc38844850d5d3dda61fd94c65524df4730c93481c18d380f1055652	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
61	2026-11-21 22:30:00	2026-11-21 23:24:00	7	4ea8bee0f30b2cad4e166a3531ba16c4d6c86572805d81f8b7cebe465e404a3a	LOGOUT	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
62	2026-11-23 22:25:00	2026-11-23 23:41:00	7	f5d544f5b944d16a119c018bbe311d8934b5bd7e60c7fba726ee39a965625ee2	EXPIRADA	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
63	2026-11-25 17:14:00	2026-11-25 17:20:00	7	633f8bcddf95a09b7c575ad4a537d675c6643e700c0a0e63a21f464d9274beaa	EXPIRADA	186.46.48.26	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
64	2026-11-12 14:37:00	2026-11-12 15:21:00	8	00790d63182ae300e73cde951de64f12cf48fb5c179254554a96b887db766226	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
65	2026-11-13 23:13:00	2026-11-14 00:04:00	8	c7049e7cd0db98c531d760d3160d49ca8c48becdd5b94d3968abcd8fa245dcf5	EXPIRADA	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
66	2026-11-16 17:48:00	2026-11-16 19:12:00	8	9287f3d52138bec2b8c1001eb941ccc787ed134cde31f631e926bfddcc8042a2	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
67	2026-11-18 15:55:00	2026-11-18 16:20:00	8	999f15f0af27e24ded1cd8ac4b786189ed4ea8ab502924a1f9750e7b52287b65	EXPIRADA	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
68	2026-11-19 16:20:00	2026-11-19 17:09:00	8	de7a4d78623d89a10885f81626849ca7e2d93b1e8aa03d98c1ce79fde8456e77	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
69	2026-11-20 18:25:00	2026-11-20 19:46:00	8	ef4685b24b860609749a6c893e71dc7cb5f9ab2a9b1184d565168458fc58ee48	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
70	2026-11-21 12:50:00	2026-11-21 13:10:00	8	465040f0cfc95d3955d72684d90b8008c754630388f080c783c1b4043720c8ed	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
71	2026-11-24 12:07:00	2026-11-24 12:12:00	8	76092122a67fcb2b3c58c3b80590b05d88efb7570ee88d354132f38c18bf048e	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
72	2026-11-25 20:55:00	2026-11-25 21:43:00	8	3586d7df99484563cc9cbbe97846bc16bb5aeb26b3d7ab1f44f5db9babdc5a9e	LOGOUT	186.46.117.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
73	2026-11-12 21:31:00	2026-11-12 22:05:00	9	41954d74fb8d43346f63d8f1e71095ae6acec67264e664087eb65d75b8facb23	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
74	2026-11-13 14:33:00	2026-11-13 14:54:00	9	dc302d25ffd1b7d32e10a0e0895e317889d7181de3b79357a2c406319f315406	EXPIRADA	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
75	2026-11-15 23:18:00	2026-11-16 00:21:00	9	314ebd1c48406e078f7c6051fd139243ec26081c430dafeb1e3084dcf42977ba	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
76	2026-11-19 23:00:00	2026-11-20 00:13:00	9	962f595e5d2ee6e629839922f4f32f49a160242e818524de45b6b55ac6cf2417	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
77	2026-11-20 14:44:00	2026-11-20 15:59:00	9	be2c063541a6e96660b212055859fa93133b37801f4a2a2dd7dbc49a9d161c39	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
78	2026-11-22 21:41:00	2026-11-22 22:37:00	9	b406ac081e98bdb3b04eda8b5d77dda667d616c9bcbd3520d33036a98125f07e	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
79	2026-11-24 21:28:00	2026-11-24 22:28:00	9	2d080c887d8f5209f55c68d9a21284d27ca4c175565ce1bf19371d4bbbfa6782	EXPIRADA	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
80	2026-11-25 19:32:00	2026-11-25 20:49:00	9	9524dd65b42809c05958a670e322a48722016e83df92215b3038fed665327221	LOGOUT	186.46.154.188	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
81	2026-11-13 20:02:00	2026-11-13 21:25:00	10	9bcf3740b0b832bef1db57c85516a2e3176311f0cd10e36bf14d4e5b789964a9	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
82	2026-11-14 20:53:00	2026-11-14 22:10:00	10	485cdccc80487ee0386fa9e8e5e9034a5692341d7e3d5a1acd09a8bff785e3b9	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
83	2026-11-15 16:07:00	2026-11-15 17:22:00	10	8202a5a587d6fdfa1167ef90e12fb23ad4f2249d292153154c66c6ba22c8a24e	EXPIRADA	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
84	2026-11-16 15:38:00	2026-11-16 15:51:00	10	0f202019dca7311f393b81c1faedc20e6f8c14152cbe25e63f85969f250142d4	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
85	2026-11-17 17:29:00	2026-11-17 18:00:00	10	a5eef9bb5096720826c8c493efad9122e06b7830a74f8f84dd818b24b07c79cb	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
86	2026-11-18 21:52:00	2026-11-18 22:43:00	10	8dca04bf63939113ac70935dac043a55bb7e96030ae4dc4d8786e3ab816ac0fb	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
87	2026-11-20 15:40:00	2026-11-20 16:20:00	10	6c19ea836da9f07a68115ec041d9ebe7080dd678aa217e3e6ec6037e343531bf	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
88	2026-11-21 17:03:00	2026-11-21 18:25:00	10	920396e69df15e51557361181b700df93f84855bac9e670380687dc397c17565	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
89	2026-11-22 14:49:00	2026-11-22 15:15:00	10	557f803bd583cb64de6879af546fa3b3cf85d0e95722fb6a1b1858f9a782e80f	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
90	2026-11-23 23:02:00	2026-11-24 00:14:00	10	7a08736e0e4390d67135a4f827d1ea435782520852e91878006693fd610174f9	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
91	2026-11-24 21:51:00	2026-11-24 22:33:00	10	dee553f00fbd04bd94fc5c93ab4cf244d5a06d80923b28e7bee1d65ab8e471d8	LOGOUT	186.46.174.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
92	2026-11-12 23:53:00	2026-11-13 00:14:00	11	22e4c446df79bc2e74d96394dea4ce895fc53df7b6e7abdcea11a404f8136978	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
93	2026-11-13 13:15:00	2026-11-13 14:01:00	11	ec5e36c8cb9085d65d852724a4dccf7de6c3ca363409d67b59ba071c8b9edf54	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
94	2026-11-16 18:28:00	2026-11-16 18:33:00	11	ece79c1dfad5a50c4a3b65a3d09d9f98f5b21a636c3e2b78fe45720e2a8e819f	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
95	2026-11-18 23:50:00	2026-11-18 23:56:00	11	81bf697edf6983434057fe520cc4d967550797ec79f14dc3a982b847ea32dda8	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
96	2026-11-19 19:05:00	2026-11-19 19:55:00	11	f1a91a6e07aad8affd0238832e30847f4a1e1c67e62139f5b3e4898131bb93b3	EXPIRADA	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
97	2026-11-21 18:30:00	2026-11-21 18:47:00	11	b67c1d5ea75af6ba8368df59f2bf87c5f294df85adaba46ca55562bc32187b5e	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
98	2026-11-22 23:09:00	2026-11-23 00:18:00	11	75027709f2e002eae486176399726dadc85a2c20515bac011b2381e6749e20b6	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
99	2026-11-23 17:36:00	2026-11-23 18:53:00	11	6b540f56fb5fbb6ec9f86c5835aaf1cb256684ea27cfd3ac1d73ba75c9fe1294	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
100	2026-11-24 19:43:00	2026-11-24 21:05:00	11	466c8caa51d911a8f856717146f34682fedeeffd90522b3a8d2a508202c8f649	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
101	2026-11-25 23:24:00	2026-11-26 00:10:00	11	145040db80f0195193b896e281ecffd2d45d214195842bd7f5254ac08b8e41cf	LOGOUT	186.46.126.82	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
102	2026-11-17 14:58:00	2026-11-17 15:15:00	12	d837dc8a3f6f0e9583d6e8ce8ca848a0e16da69dc2f8ce04d3bf62290329739f	EXPIRADA	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
103	2026-11-18 13:13:00	2026-11-18 14:02:00	12	a6f9b207070bf5b48580faa008d78aa439e76461bfec3902259b9086498a2765	LOGOUT	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
104	2026-11-19 19:41:00	2026-11-19 20:59:00	12	78ee9bfd298cd28ecb376892a0b2949ba7ec58e6d0ea62305dfe3d29f5106882	EXPIRADA	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
105	2026-11-20 22:30:00	2026-11-20 23:44:00	12	8fb90838206947cc44b36acea9110c3f38887fff6cdb44b04277dcc019e9db96	LOGOUT	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
106	2026-11-21 16:47:00	2026-11-21 17:28:00	12	33a6ba48343d5ccc8a8ef1839e886ab178e4ea1d75df6689e3081115aca1c7ac	LOGOUT	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
107	2026-11-22 15:24:00	2026-11-22 16:14:00	12	377511f3a725267677fe26d1b4acd5983107645b1a275d79d4ad2ea89af6b035	LOGOUT	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
108	2026-11-23 13:19:00	2026-11-23 14:08:00	12	45100f680de8fe637f340f8085f84b894438f7796576273f3de807749978ec0f	LOGOUT	186.46.171.155	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
109	2026-11-12 16:58:00	2026-11-12 17:25:00	13	ac4aa86f6bdb7cb8d759a3c23ee80d9aeac30b39b0f360d04915e45b1ba70bc9	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
110	2026-11-13 20:06:00	2026-11-13 20:53:00	13	79d311409dd6cb8c6d6bb8bc5537458ffeed3c5da99f3dbfce23eea4d2d1f1af	EXPIRADA	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
111	2026-11-14 12:22:00	2026-11-14 13:42:00	13	7e4fc65bcea8ba52518a2d9988fe2c533225a702decc083b109fd51a366eb86c	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
112	2026-11-18 12:14:00	2026-11-18 13:16:00	13	48d79d815dba234ce032cc773eae6b98bab1b7461ab08bbeb5df64549dd0617f	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
113	2026-11-19 16:13:00	2026-11-19 17:01:00	13	fc99d721de475d445ddd1180c39a42c99ebd4303fa63c06e33d34b0539e7034c	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
114	2026-11-20 17:39:00	2026-11-20 17:51:00	13	6c83ff0b0d248a11055ea5802169d4c039dcf976f3eebdeafacd0e2591a32a06	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
115	2026-11-21 18:28:00	2026-11-21 19:50:00	13	e1b9702fc8b75f9fd4df83a0f6479bb172727f270a00295fca79cf771065e882	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
116	2026-11-22 16:39:00	2026-11-22 17:33:00	13	7838ac9013f25babe098e60dce282a4e9e78962296e90079253db6c3ce9ff60c	EXPIRADA	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
117	2026-11-24 23:49:00	2026-11-25 00:42:00	13	c1ffb9480a68a771e115589d0c87c55dcc61790c0235b96a74a8591e79186a09	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
118	2026-11-25 19:13:00	2026-11-25 19:54:00	13	6ece3442bfa5c86ae84c1f29f898d370f4d993a012e58363160b95e41a483502	LOGOUT	186.46.100.214	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
119	2026-11-12 18:21:00	2026-11-12 18:44:00	14	a3cd9754237f18597d0405a6629131601b8fdf86aa768e7f6e26458fcec92b9d	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
120	2026-11-13 18:10:00	2026-11-13 19:05:00	14	a77bd36f0d9cd27c82b4c37cbd283bea922929152832a57bd689162b9e68f599	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
121	2026-11-15 21:47:00	2026-11-15 22:49:00	14	ba32ac5340af03626c8ac7c257ece6180af7fba77f53061aa41416b634a039c5	EXPIRADA	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
122	2026-11-16 13:38:00	2026-11-16 14:15:00	14	06927dffc0ce2f31b5fc6acefa96c76b292bd03deef9128da1f7c5b842c7dee1	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
123	2026-11-17 16:41:00	2026-11-17 17:42:00	14	1db43b84716d20eabcf1dcd8822fdbe804ac599ff677a1467e6edff0e36922d7	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
124	2026-11-18 16:36:00	2026-11-18 16:45:00	14	9850df5272b31903eaae37666ee841ce1068debfc3ae2e7a720ca4089da63330	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
125	2026-11-20 20:56:00	2026-11-20 21:08:00	14	6555293b14594fed003c8b02ebab5a547f06ee38b661efb8ffe25c4db2fdcce3	EXPIRADA	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
126	2026-11-21 21:47:00	2026-11-21 22:19:00	14	97352c5786e30bbff13911dceac7620d6596fe2137795412c0d719a79a6a3da2	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
127	2026-11-23 14:27:00	2026-11-23 14:57:00	14	94950cd0ffb3bc0a97b1f0c839fea3bed9e3d8a18fccd04d207acc8e17685383	EXPIRADA	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
128	2026-11-24 22:54:00	2026-11-24 23:00:00	14	35b0a5009100d0fb4629ba31ee2b9bbfea56eb349ed0d7b93d0e669f2cd39f29	LOGOUT	186.46.187.197	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
129	2026-11-12 14:53:00	2026-11-12 16:07:00	15	db06dcb9418b9eaaf06e8f5927509a51a4d7b43e447a562c06c7ea555de58616	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
130	2026-11-15 13:52:00	2026-11-15 14:15:00	15	b9113e4c9d4e90957ba6b7d0fea38a40304e9f3e1fb41c6d064cb85a9fe4c1b8	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
131	2026-11-20 23:50:00	2026-11-21 00:49:00	15	2a91cdc1a06d8f80aeafdf720652ff28e5a3162c847a2aebec9118ecb4215969	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
132	2026-11-21 12:54:00	2026-11-21 14:21:00	15	5f4f971e88f4c19737c4220f8a657a764ddf3983577eefada47e70662ac3e216	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
133	2026-11-23 15:10:00	2026-11-23 15:44:00	15	cfb54270e01470b1ee9e4ffeee39091b381e83f11496f452dbacf654aad8f528	EXPIRADA	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
134	2026-11-24 12:35:00	2026-11-24 12:44:00	15	7ebadb8af9dfc1f634270a5345aa3a86bd8739917d492ea4cda9b27131c23a79	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
135	2026-11-25 18:12:00	2026-11-25 18:17:00	15	42ffdbc55baf3629e83029b1a6a08acff0156f90c2bbe5011b77bf4533755d01	LOGOUT	186.46.208.168	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
136	2026-11-13 16:25:00	2026-11-13 16:40:00	16	e4e139c9f950d7da921e54e8876b5ae065b1cdb455ebd315b5eef8169cfcb505	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
137	2026-11-15 22:11:00	2026-11-15 23:24:00	16	a826f2deff5e7c0795710dff78aea93ba1244881d0af1369efe5e2fae2862425	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
138	2026-11-16 14:40:00	2026-11-16 15:29:00	16	e64ab74352841fd062253df42d4897a3ba930f61d399998e76c8cee274df809e	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
139	2026-11-21 21:29:00	2026-11-21 22:19:00	16	e7818b44dcfa3978774cc042791e9dea101ee9aae1bea572bebf4824c487caa4	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
140	2026-11-22 21:02:00	2026-11-22 21:24:00	16	1fa3c224dc15539f1d1f5fbd150a11e23f65893052826b1c4b9833b923ccd806	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
141	2026-11-23 18:23:00	2026-11-23 18:43:00	16	f907c2d2788415b53e3db574cb38fa5eeb498b262619a14f53772ce6c4de1d61	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
142	2026-11-24 15:38:00	2026-11-24 15:51:00	16	f3aef314c413b74c902d72ebad8d150afd483170ce0a943451613b965baf08a2	LOGOUT	186.46.193.192	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
143	2026-11-16 19:56:00	2026-11-16 20:47:00	17	a7fdc81b7f5ee3b128264b10b361ea5c36e881a4448907f83898b0c390035d9a	LOGOUT	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
144	2026-11-17 14:11:00	2026-11-17 15:01:00	17	f6c4b70659a20e9bc6c21e2701689c2e20a8032edb628607888cd906e2955732	EXPIRADA	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
145	2026-11-19 20:42:00	2026-11-19 21:43:00	17	11b05aab1f82bbdd0331c88a680401b431a1547cc834cf19300275db4081475f	EXPIRADA	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
146	2026-11-23 17:04:00	2026-11-23 17:52:00	17	9a90ebaa148a48e72eb0dd903e1c2f88d8170c5138756d0787c04c98e355d96c	EXPIRADA	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
147	2026-11-25 23:48:00	2026-11-26 00:29:00	17	50f66f65bda1b7cf60da659321ed88c6dd96eb0c9d5507b4626f095becd2e19d	EXPIRADA	186.46.68.161	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
148	2026-11-16 15:41:00	2026-11-16 16:31:00	18	3825c8865d624b3a2d3de3485f4aa5c95bc21cffb29e2ebdae1d993bd99f0ad6	EXPIRADA	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
149	2026-11-17 22:06:00	2026-11-17 22:31:00	18	4104a7524ee4677b6953e7aeb51f22224ef689c61a43f3aafaecbb46ff97e017	LOGOUT	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
150	2026-11-18 16:51:00	2026-11-18 18:15:00	18	b2d9a732904a94d56a9babf00c58107969bc1ee941294679c21b55df71d73e25	LOGOUT	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
151	2026-11-19 20:34:00	2026-11-19 21:27:00	18	fb23c05fc986754ba8f894052b82f9123a9e85a4d113892d680cb1beb51e8d74	EXPIRADA	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
152	2026-11-22 18:13:00	2026-11-22 19:28:00	18	469de2c87391ceae62ebf6472f0b5702c7ddadfe3df248907aed7a84e5364083	LOGOUT	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
153	2026-11-24 16:58:00	2026-11-24 17:35:00	18	dd3a1902141f61951f84c726a2545f4347f31a35b19bd952041511953ed23a3b	LOGOUT	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
154	2026-11-25 23:40:00	2026-11-26 00:28:00	18	f477380a581d2b927cc6ac7e012bf1c5ff0592ab93cc43560f204d1e0b14a5da	LOGOUT	186.46.43.251	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
155	2026-11-13 17:42:00	2026-11-13 19:06:00	19	a6247e56fa684ef595e2de5c9e7099cd2aeb683ce85e8a5a4c6a4f62c5653acc	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
156	2026-11-14 13:12:00	2026-11-14 13:49:00	19	a9dcb274f577796bff782433810e4ec6eb8c7561e8553de14f996ce77b731329	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
157	2026-11-17 18:33:00	2026-11-17 19:45:00	19	9b664c713acd7d9ad6b8de53fb8d4b995d435fbb249a78e02d9dc40b8f7e196e	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
158	2026-11-20 19:22:00	2026-11-20 19:57:00	19	58ef9c9e90175ddc3ccac30908488d43994bd62fc38495056f05542d9585934a	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
159	2026-11-21 22:55:00	2026-11-22 00:03:00	19	f06ba4ea232f3d973c8a71dbc96cabc87f90c894186fb60c168faa1b96d31bef	EXPIRADA	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
160	2026-11-22 16:22:00	2026-11-22 17:36:00	19	c29bee7a6dd560b6751c282d73ae9c98936ddc437e6cf71222c4aede79464635	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
161	2026-11-24 14:24:00	2026-11-24 14:59:00	19	ef121129a71199829574d030ba726a94653b306915089bc9ebe8989d312f41f1	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
162	2026-11-25 14:34:00	2026-11-25 15:46:00	19	278b285067cef5227b5b714a3f262762ddfcbb8d0e09da25d1bb8b3dc4e3d1ca	LOGOUT	186.46.34.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
163	2026-11-12 16:51:00	2026-11-12 17:56:00	20	6d5f9a61701ef2f8cfa56d65a9b80325c22cffc1bbe2f5296afcdfa1cafe357d	EXPIRADA	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
164	2026-11-13 20:12:00	2026-11-13 21:01:00	20	8aa8da4e0920eb3850a4a57b6a5e56f3dc9606ff07c28012fc1eec66fa076b45	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
165	2026-11-14 17:43:00	2026-11-14 18:01:00	20	da7a28f111dd9e1d95d903841a2c95fb5c3a67cd926eb37c05f000cec5b4be64	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
166	2026-11-15 17:01:00	2026-11-15 17:51:00	20	f0b54f196daa7a726aa7dc21a465cd6467e6f146f354924674e05590af9182eb	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
167	2026-11-18 17:51:00	2026-11-18 18:55:00	20	0f27878d5671c39739ae2d277c8a45467102078cbef38779b3e0aa1be10db9c9	EXPIRADA	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
168	2026-11-19 13:05:00	2026-11-19 14:35:00	20	0eef348cc65bae04d4a5424892068ffecad5441fbccf3dd37a1a2c5dc23738db	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
169	2026-11-20 19:44:00	2026-11-20 21:07:00	20	655307888246d6ac2da3843262da153ba4169edb141265eb2162570ea49fd9bb	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
170	2026-11-21 14:57:00	2026-11-21 15:58:00	20	ca9c081edacc2655efb232fa98cc5b3bbe542539982317816eee753e97dd4c74	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
171	2026-11-22 12:10:00	2026-11-22 13:07:00	20	6e74d93665cc8788ec5ef35ddd780c237d09a96eeab70c232a7109fffeb825df	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
172	2026-11-23 21:00:00	2026-11-23 21:29:00	20	9bb3aede7542cc18351cc8e6cf02549b0334b31847b200b03b6ebc6085613bdb	EXPIRADA	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
173	2026-11-24 23:45:00	2026-11-25 01:02:00	20	2c54dab61caee798071046b76a979c1791eaa32621639d47f45d5019068d5954	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
174	2026-11-25 12:20:00	2026-11-25 13:14:00	20	87ccc51a51ca42f3ebccbe70acd4034e6acc3a06edb8f5b739a7a8ab031896f0	LOGOUT	186.46.102.169	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
175	2026-11-12 18:39:00	2026-11-12 18:54:00	21	0af90ed82a750164b7a679e47d37a7c68026177629c90640424417781736e2ef	EXPIRADA	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
176	2026-11-15 21:04:00	2026-11-15 22:11:00	21	c4799a893e577ed22d4d669025a593c11197c6b9b2bb8d30e6d5a637594ed0d6	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
177	2026-11-16 16:26:00	2026-11-16 16:45:00	21	8c4602216b23039f66b76fb40c9955797285333c22fbe6529c6d7201e34266c0	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
178	2026-11-17 19:56:00	2026-11-17 20:27:00	21	d1ba5b5119a128cb339c02d67a2843c507988546a529d7804354ae5536dcf102	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
179	2026-11-18 20:26:00	2026-11-18 21:03:00	21	bb51543090769239ddbf6a2f32dfba0b1d1c1b00beb7df4904824492e3f9b303	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
180	2026-11-20 14:28:00	2026-11-20 14:41:00	21	7df419bf9f03df8c868a3b1b3e2810e7044065c79e446c12cf97071bd476b3eb	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
181	2026-11-24 20:03:00	2026-11-24 20:23:00	21	5370af8add4102f20257bf0334957bfce5b38a7c1282955355a6ad614f73cd05	EXPIRADA	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
182	2026-11-25 18:02:00	2026-11-25 18:57:00	21	33881070c46c08b1e3fa0f8c3942eb32ec1d7bf980dc5b22f82e85fb723bb448	LOGOUT	186.46.106.164	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
183	2026-11-12 22:13:00	2026-11-12 22:22:00	22	6f7b966fadee19549896748fd41d98cf87baf3e422fa3eb7b239f21196ab3317	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
184	2026-11-13 19:23:00	2026-11-13 19:44:00	22	7709b5c8c998afcd1c7f80c698990115ff27dc2241fcc7f2530d1e1368a0660f	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
185	2026-11-14 17:17:00	2026-11-14 18:45:00	22	ed99685b208e6e900ef6c4024b5c49cc47e7425bdc694697af8ef3d89f08f39c	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
186	2026-11-15 14:37:00	2026-11-15 15:56:00	22	f6156c8068882f7ccc5ea42f312b06d8c29b94b9768480ab3a4fce7f47d5efc8	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
187	2026-11-16 21:01:00	2026-11-16 21:26:00	22	798c0278687584e851b74a5b63261c5de58783bdd64c60c71169fd368485f714	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
188	2026-11-17 12:54:00	2026-11-17 13:40:00	22	38b8fe3ec8a4d48f43a915d902e91bd077e9867ea15fa9156d37f9709e256234	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
189	2026-11-20 18:10:00	2026-11-20 19:37:00	22	1c9fd6760f78dc102beebd71e6995ea6f4bc6f4fd660b8b06b137d9e18284e1f	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
190	2026-11-21 22:08:00	2026-11-21 23:08:00	22	5765c275f2f9e1e7a12e6394569cd2b532f43d98db3c06091b04b0f02d0edfc5	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
191	2026-11-23 19:18:00	2026-11-23 19:50:00	22	29a4adc163f1ddca51b05c7f9e1cfc34d07bf4dcee610c2762d5bf5431fead50	EXPIRADA	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
192	2026-11-24 18:35:00	2026-11-24 19:26:00	22	57bb566d3c84470bc7877e24a3c8e6e56aea104688f9bde37da1de2cd32d6a25	EXPIRADA	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
193	2026-11-25 21:43:00	2026-11-25 23:09:00	22	9ea7a487c84f7ca3ecbf32efd96859be4774e8206c01dcba3c008faa50d71705	LOGOUT	186.46.68.88	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
194	2026-11-12 17:19:00	2026-11-12 17:27:00	23	fd957d7125cd655157eb02a186b47b2737cc1db41473834717171b90e498a68b	LOGOUT	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
195	2026-11-14 15:37:00	2026-11-14 16:29:00	23	441a2dd3cfe514dcf9bdfdff4e5db604187eef4891228e43f908e52e55987b4b	LOGOUT	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
196	2026-11-15 18:05:00	2026-11-15 18:14:00	23	8d3dfc4e800552e2cec7ffb52f1eec6248af76f33dfb287144f72d821d3df056	EXPIRADA	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
197	2026-11-16 14:56:00	2026-11-16 15:54:00	23	3387811f5a571b05864f7948e07c1aca97e66e3a7f53d57803278d8e32e9be1d	EXPIRADA	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
198	2026-11-19 18:23:00	2026-11-19 18:58:00	23	28397f99948bdea96353a1a8dd1cb9499bf7876b229bf80920cbad81cf7c5e1d	LOGOUT	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
199	2026-11-20 15:39:00	2026-11-20 16:50:00	23	0ae238e3e4c71e0210dc0bd0da194b83ba0b6d7dab306873f849c74712b294af	EXPIRADA	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
200	2026-11-22 15:11:00	2026-11-22 16:04:00	23	9c4678f3b973cf88f154f67b5a7975dbc7fefba5634a5639a20a284a96cf39c2	LOGOUT	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
201	2026-11-23 19:31:00	2026-11-23 19:59:00	23	b3423407cb197e926116ad4978524600365aaeaf3c3315987af8b9d7663a5fc0	LOGOUT	186.46.90.42	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
202	2026-11-12 13:48:00	2026-11-12 14:46:00	24	a145d858d2c031234d77b074088a7fbbbad5d4f18ca7b7542a8e20ca858e153b	EXPIRADA	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
203	2026-11-13 17:35:00	2026-11-13 17:54:00	24	64a0910ba5f7653dcf1bace05595cd82a092d75ea28f2e1000d9a0105d2b6195	LOGOUT	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
204	2026-11-14 23:39:00	2026-11-15 00:06:00	24	a0f50681021609e49774c53f4b9f5f03e9a8b1e34766d8618addcea69d709fcb	LOGOUT	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
205	2026-11-16 13:28:00	2026-11-16 14:37:00	24	1970301f786f76c3654c3222a3df4bef060824f4ad275c76d3ecb13449bd7ab5	LOGOUT	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
206	2026-11-18 16:12:00	2026-11-18 16:26:00	24	22328691d14c5a93712120877ddf50a02345bc9e9901b2f79e3f7edfc55d3f67	LOGOUT	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
207	2026-11-22 18:28:00	2026-11-22 19:50:00	24	c057d172954ae20c6d10fba294cad3b2f2579977df8aaf9a6561511666149c97	EXPIRADA	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
208	2026-11-25 15:18:00	2026-11-25 16:18:00	24	f353cd0a50e0d4d50a95485a036381c642b9774774641bf60d237a90925e37d1	LOGOUT	186.46.130.89	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
209	2026-11-12 23:14:00	2026-11-12 23:47:00	25	f531f031b8c5947c4bf68cee886fa7c30077348dd38cae5ae3cb02aff8b7a66a	LOGOUT	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
210	2026-11-14 23:31:00	2026-11-14 23:48:00	25	4eb4edb80458fcb12e9165744c5901842dddd80624800d640414ffce116697b6	LOGOUT	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
211	2026-11-15 16:41:00	2026-11-15 17:26:00	25	c9ec90afd0d73defe73197a330626deeb03a6daccced3234416183baa8b23059	EXPIRADA	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
212	2026-11-16 20:17:00	2026-11-16 21:41:00	25	0b1a9bbea9f8ca9661a10de2f733f8d8fc5e1b0dba6134f415b34834e050c254	EXPIRADA	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
213	2026-11-20 15:57:00	2026-11-20 16:25:00	25	2b4f8eca44de4c12e7f7a915cef3d3e73821c0fff7858fc673a40c288e95e534	LOGOUT	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
214	2026-11-21 20:19:00	2026-11-21 20:25:00	25	6827aec657e0c1a779ed7fe7d76aba9725dd3c60ba0ef820fb8904623dd4e76b	LOGOUT	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
215	2026-11-24 13:18:00	2026-11-24 14:39:00	25	2da34a8e6afe84c08b38f812c85350435dbc710d629b9d258c336feca53d440e	LOGOUT	186.46.5.96	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
216	2026-11-13 22:55:00	2026-11-13 23:12:00	26	ed91f2bc0b275977249149d8fe95760aae0f9ff7a291c8ecf04639cc42e338d0	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
217	2026-11-15 23:41:00	2026-11-15 23:58:00	26	f8e53ed21a765e29147ff9b7384f3a75df3d0f1335073430928d5f7472fbff14	EXPIRADA	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
218	2026-11-16 21:22:00	2026-11-16 21:39:00	26	9164783729f67d5734f908a45b4431d3ed48011c69b7c56e6b988333fc743576	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
219	2026-11-17 23:58:00	2026-11-18 01:27:00	26	592195905aa367eedc7a34583457f740b816dc139cb2610705a3604302e0cce1	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
220	2026-11-18 15:22:00	2026-11-18 16:01:00	26	eb0b5f64deebe1e8eea82a2113b67d71bbc3517a164b10517bf8920cf66c0f4d	EXPIRADA	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
221	2026-11-19 15:58:00	2026-11-19 17:27:00	26	ecdeaf5054eb1e9f5fc06e28a60bb5ff45c7085b67ed998d5cfae057c8a3d163	EXPIRADA	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
222	2026-11-21 12:21:00	2026-11-21 12:26:00	26	30ad8be9dc068383e8e444b1aabec0be0f9fd9a3d16c1530d9d30a5f0976744a	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
223	2026-11-23 13:06:00	2026-11-23 13:50:00	26	81f7100d4f617d0756c280417d7c55422f28d5092e7b56f432feb7c7f178c4b0	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
224	2026-11-24 14:29:00	2026-11-24 15:44:00	26	39efc7ae27107004fd584b8fb959a1f82f8c68f8c01bab938fd8dc9456d3f594	LOGOUT	186.46.60.107	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
225	2026-11-12 14:39:00	2026-11-12 15:13:00	27	91596265392e3a11d09a45ace40fff5398073d3310c781aa5770ab76813cd246	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
226	2026-11-14 17:03:00	2026-11-14 17:35:00	27	5ac028c2093e4a119187df6708f380f6de2096692bb68f4717165722e0948419	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
227	2026-11-15 19:56:00	2026-11-15 20:50:00	27	7fad5b70ade5a58b75da5c3230d25b8444e39f8db3c06e3d6842d807f8179a48	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
228	2026-11-16 12:36:00	2026-11-16 13:20:00	27	baaba7b584955272bcb035dc3b19e80e8d75afebced0032eb5036531fb8c91b1	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
229	2026-11-17 14:09:00	2026-11-17 15:15:00	27	9d0118e1e9c87e84d584a96cb083c71a8a32e9411079b9b6149b10d4bdadf433	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
230	2026-11-18 12:12:00	2026-11-18 12:29:00	27	712f432e036339db001cfac8e2adb304f9b1e8f311d89174e0dd3552ac20e515	LOGOUT	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
231	2026-11-19 20:27:00	2026-11-19 20:46:00	27	5162b03d538a3eb8971b0c66cc65e30441eb9f3aa4482c54f67f73c840eafc70	EXPIRADA	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
232	2026-11-20 14:30:00	2026-11-20 15:30:00	27	6988ef1427c823985898ce98985d26bc048cf5c400450a1b7f3f00fe938fe67b	EXPIRADA	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
233	2026-11-22 17:21:00	2026-11-22 17:58:00	27	a03f390b810b686f44719f2e116f08313edbd9c4cbd452b69d0669441e855641	EXPIRADA	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
234	2026-11-23 17:46:00	2026-11-23 18:25:00	27	9f2cec5f278b0432bbd9eef09b9de1e6df2a8f937e8fd46c0469d0ede35b9b20	EXPIRADA	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
235	2026-11-25 18:59:00	2026-11-25 20:08:00	27	80c30c02e81b6c280ec68b6481501b5adaeea30aa921dd299ffab9cb46958ea6	EXPIRADA	186.46.245.242	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
236	2026-11-13 20:28:00	2026-11-13 21:40:00	28	f6c7dfa6eea6cf06c836eef6c2f228a064f71948f02b2e1f588bc5c3f735c122	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
237	2026-11-15 21:39:00	2026-11-15 22:59:00	28	8a5b430ffd9cee3fa720570f4621f8f0e328b090dcf573a2fe59051a99f98830	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
238	2026-11-16 20:09:00	2026-11-16 20:22:00	28	0021c6bde6edde3e8d9a7604af5aa9b82092f7bb721fac4b4827095906266b86	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
239	2026-11-18 14:00:00	2026-11-18 14:59:00	28	3194141230bd9151e7668bffc3f8feedff478c1b7b8aa8769dd4d3bbc5b521aa	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
240	2026-11-20 23:11:00	2026-11-20 23:22:00	28	7b23eb553c18e6cf76b25a5995379d3d74094e685ed6d25520775aae45430272	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
241	2026-11-22 20:41:00	2026-11-22 22:08:00	28	72127cdf2b617e8d541f79d2b97f4c2cd194257d9cea61e6227dccb6923f9172	EXPIRADA	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
242	2026-11-24 14:06:00	2026-11-24 14:20:00	28	4bf7a4701dcb741540768773f04bc69111ee1824f91867c50d4d70cab4f8d289	LOGOUT	186.46.104.207	Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0
\.


--
-- Data for Name: tokens_recuperacion; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.tokens_recuperacion (id_token, id_usuario, token_hash, fecha_solicitud, expira_en, usado_en, ip_solicitud) FROM stdin;
\.


--
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.auditoria_id_auditoria_seq', 28, true);


--
-- Name: intentos_login_id_intento_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.intentos_login_id_intento_seq', 298, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 9, true);


--
-- Name: persona_id_persona_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.persona_id_persona_seq', 28, true);


--
-- Name: rol_id_rol_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.rol_id_rol_seq', 2, true);


--
-- Name: rol_opciones_id_opcion_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.rol_opciones_id_opcion_seq', 5, true);


--
-- Name: sessions_id_session_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sessions_id_session_seq', 242, true);


--
-- Name: tokens_recuperacion_id_token_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tokens_recuperacion_id_token_seq', 1, false);


--
-- Name: usuarios_id_usuario_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.usuarios_id_usuario_seq', 28, true);


--
-- PostgreSQL database dump complete
--

\unrestrict ko7iI7WpSfvmZ36nhe7HxCLnhoPtRrtx56ymGSsP7wnjmsaV4Y6bOnQWaoy14cN


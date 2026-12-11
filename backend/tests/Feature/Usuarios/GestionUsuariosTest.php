<?php

namespace Tests\Feature\Usuarios;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Models\Auditoria;
use App\Models\Persona;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class GestionUsuariosTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const USUARIOS = '/api/v1/usuarios';

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->admin = Usuario::factory()->administrador()->create(['user_name' => 'Admin2026']);
    }

    public function test_el_administrador_crea_un_usuario_comun_con_el_usuario_y_el_correo_generados(): void
    {
        // 1203574901 es la cédula del enunciado: se acepta aunque no cumpla el módulo 10
        $respuesta = $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos());

        $respuesta->assertCreated()
            ->assertJsonPath('data.mail', 'jpiguavel@mail.com')
            ->assertJsonPath('data.user_name', 'JPiguave01')
            ->assertJsonPath('data.roles', ['USUARIO'])
            ->assertJsonPath('data.persona.identificacion', '1203574901')
            ->assertJsonPath('data.persona.fecha_nacimiento', '1990-05-14')
            ->assertJsonMissingPath('data.password');

        $auditoria = Auditoria::query()->where('accion', AccionAuditoria::UsuarioCreado)->sole();
        $this->assertSame($this->admin->id_usuario, $auditoria->id_usuario);
    }

    public function test_responde_con_el_enlace_de_registro_y_guarda_solo_el_hash_del_token(): void
    {
        $enlace = $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())
            ->assertCreated()
            ->json('enlace_registro');

        $this->assertStringStartsWith(rtrim(config('seguridad.recuperacion.url_frontend'), '/').'/completar-registro?token=', $enlace);

        $usuario = Usuario::query()->where('user_name', 'JPiguave01')->sole();
        $token = TokenRecuperacion::query()->where('id_usuario', $usuario->id_usuario)->sole();
        $this->assertSame(hash('sha256', $this->tokenDelEnlace($enlace)), $token->token_hash);
        $this->assertEqualsWithDelta(now()->addHours(config('seguridad.registro.horas_vigencia'))->timestamp, $token->expira_en->timestamp, 5);
        $this->assertStringStartsWith('$argon2id$', $usuario->password);
        $this->assertStringNotContainsString($this->tokenDelEnlace($enlace), Auditoria::query()->pluck('datos')->toJson());
    }

    public function test_con_el_enlace_el_usuario_define_su_contrasena_una_sola_vez(): void
    {
        $enlace = $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())->json('enlace_registro');
        $datos = ['token' => $this->tokenDelEnlace($enlace), 'password' => 'Usuario#2026', 'password_confirmation' => 'Usuario#2026'];

        $this->assertSame(EstadoUsuario::Pendiente, Usuario::query()->where('user_name', 'JPiguave01')->value('status'));

        $this->postJson('/api/v1/auth/restablecer', $datos)->assertOk();
        $this->postJson('/api/v1/auth/restablecer', $datos)->assertUnprocessable()->assertJsonPath('codigo', 'TOKEN_INVALIDO');

        $usuario = Usuario::query()->where('user_name', 'JPiguave01')->sole();
        $this->assertTrue(Hash::check('Usuario#2026', $usuario->password));
        $this->assertSame(EstadoUsuario::Activo, $usuario->status);
    }

    public function test_una_cuenta_pendiente_no_ingresa_y_sus_intentos_no_la_bloquean(): void
    {
        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())->assertJsonPath('data.status', 'PENDIENTE');

        foreach (range(1, 4) as $intento) {
            $this->postJson('/api/v1/auth/login', ['identificador' => 'JPiguave01', 'password' => 'Usuario#2026'])->assertUnauthorized();
        }

        $usuario = Usuario::query()->where('user_name', 'JPiguave01')->sole();
        $this->assertSame(EstadoUsuario::Pendiente, $usuario->status);
        $this->assertSame(0, $usuario->intentos_fallidos);
    }

    public function test_si_el_enlace_vence_sin_usarse_la_cuenta_queda_inactiva(): void
    {
        $this->comoUsuario($this->admin);
        $this->postJson(self::USUARIOS, $this->datosValidos())->assertCreated();
        $activo = $this->crearComun('Ana', 'Zambrano Mora', '0918273645');

        // La sesión del administrador vence antes que el enlace: vuelve a ingresar
        $this->travel(config('seguridad.registro.horas_vigencia') + 1)->hours();
        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos(['nombres' => 'Luis', 'apellidos' => 'Cedeño Vera', 'identificacion' => '1712345679']))->assertCreated();

        $this->artisan('usuarios:inactivar-pendientes')->assertSuccessful();

        $this->assertSame(EstadoUsuario::Inactivo, Usuario::query()->where('user_name', 'JPiguave01')->value('status'));
        $this->assertSame(EstadoUsuario::Pendiente, Usuario::query()->where('user_name', 'LCedeno01')->value('status'));
        $this->assertSame(EstadoUsuario::Activo, $activo->refresh()->status);
    }

    public function test_el_administrador_reactiva_una_cuenta_inactiva_con_un_enlace_nuevo(): void
    {
        $this->comoUsuario($this->admin);
        $id = $this->postJson(self::USUARIOS, $this->datosValidos())->json('data.id');

        $this->postJson(self::USUARIOS."/{$id}/enlace-registro")->assertConflict()->assertJsonPath('mensaje', 'La cuenta no está inactiva.');

        Usuario::query()->whereKey($id)->update(['status' => 'INACTIVO']);
        $this->getJson(self::USUARIOS."/{$id}")->assertJsonPath('data.permisos.generar_enlace', true);

        $enlace = $this->postJson(self::USUARIOS."/{$id}/enlace-registro")
            ->assertOk()
            ->assertJsonPath('data.status', 'PENDIENTE')
            ->json('enlace_registro');

        $this->postJson('/api/v1/auth/restablecer', [
            'token' => $this->tokenDelEnlace($enlace),
            'password' => 'Usuario#2026',
            'password_confirmation' => 'Usuario#2026',
        ])->assertOk();
        $this->assertSame(EstadoUsuario::Activo, Usuario::query()->findOrFail($id)->status);
    }

    public function test_no_se_genera_un_enlace_para_un_administrador(): void
    {
        $otroAdmin = Usuario::factory()->administrador()->create(['status' => 'INACTIVO']);

        $this->comoUsuario($this->admin)->postJson(self::USUARIOS."/{$otroAdmin->id_usuario}/enlace-registro")->assertForbidden();
    }

    public function test_un_homonimo_recibe_el_usuario_y_el_correo_con_el_siguiente_numero(): void
    {
        $this->comoUsuario($this->admin);

        $this->postJson(self::USUARIOS, $this->datosValidos())->assertCreated();
        $this->postJson(self::USUARIOS, $this->datosValidos([
            'nombres' => 'José Luis',
            'apellidos' => 'Piguave Lucas',
            'identificacion' => '1309876541',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.user_name', 'JPiguave02')
            ->assertJsonPath('data.mail', 'jpiguavel1@mail.com');
    }

    public function test_ignora_el_usuario_que_llegue_en_la_solicitud(): void
    {
        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos(['user_name' => 'Elegido2026']))
            ->assertCreated()
            ->assertJsonPath('data.user_name', 'JPiguave01');
    }

    public function test_el_usuario_generado_no_repite_uno_existente_sin_distinguir_mayusculas_ni_uno_eliminado(): void
    {
        Usuario::factory()->create(['user_name' => 'JPIGUAVE01']);
        Usuario::factory()->create(['user_name' => 'jpiguave02'])->delete();

        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())
            ->assertCreated()
            ->assertJsonPath('data.user_name', 'JPiguave03');
    }

    public static function datosInvalidos(): array
    {
        return [
            'identificación de 9 dígitos' => ['identificacion', '120357490', 'La identificación debe tener exactamente 10 dígitos.'],
            'identificación con letras' => ['identificacion', '12035749A1', 'La identificación debe tener exactamente 10 dígitos.'],
            'identificación con cuatro iguales' => ['identificacion', '0912222234', 'La identificación no puede tener cuatro dígitos iguales consecutivos.'],
            'nombres sin letras' => ['nombres', '1234', 'El campo nombres debe contener al menos una letra.'],
            'fecha con otro formato' => ['fecha_nacimiento', '14/05/1990', 'Ingrese una fecha válida en el campo fecha de nacimiento.'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_aplica_las_reglas_de_negocio(string $campo, string $valor, string $mensaje): void
    {
        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos([$campo => $valor]))
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonFragment([$campo => [$mensaje]]);
    }

    public function test_los_campos_son_obligatorios(): void
    {
        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento'], 'errores');
    }

    public function test_la_identificacion_no_se_repite(): void
    {
        Persona::factory()->create(['identificacion' => '1203574901']);

        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonPath('errores.identificacion', ['La identificación ya está registrada.']);
    }

    public static function usuariosInvalidos(): array
    {
        return [
            'usuario corto' => ['Corto1A', 'El usuario debe tener entre 8 y 20 caracteres, solo letras y números.'],
            'usuario largo' => ['Usuario12345678901234', 'El usuario debe tener entre 8 y 20 caracteres, solo letras y números.'],
            'usuario con símbolo' => ['Usuario_2026', 'El usuario debe tener entre 8 y 20 caracteres, solo letras y números.'],
            'usuario sin mayúscula' => ['usuario2026', 'El usuario debe tener al menos una letra mayúscula.'],
            'usuario sin número' => ['UsuarioNuevo', 'El usuario debe tener al menos un número.'],
        ];
    }

    #[DataProvider('usuariosInvalidos')]
    public function test_al_editar_aplica_las_reglas_del_usuario(string $valor, string $mensaje): void
    {
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');

        $this->comoUsuario($this->admin)->patchJson(self::USUARIOS."/{$usuario->id_usuario}", ['user_name' => $valor])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('errores.user_name', [$mensaje]);
    }

    public function test_al_editar_el_usuario_es_unico_sin_distinguir_mayusculas(): void
    {
        Usuario::factory()->create(['user_name' => 'JPiguave01']);
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');

        $this->comoUsuario($this->admin)->patchJson(self::USUARIOS."/{$usuario->id_usuario}", ['user_name' => 'JPIGUAVE01'])
            ->assertUnprocessable()
            ->assertJsonPath('errores.user_name', ['El usuario ya está registrado.']);
    }

    public function test_no_se_reutiliza_la_identificacion_de_una_cuenta_eliminada(): void
    {
        $eliminado = Usuario::factory()
            ->for(Persona::factory()->state(['identificacion' => '1203574901']))
            ->create();
        $eliminado->delete();
        $eliminado->persona->delete();

        $this->comoUsuario($this->admin)->postJson(self::USUARIOS, $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['identificacion'], 'errores');
    }

    public function test_lista_paginada_desde_el_servidor(): void
    {
        Usuario::factory()->count(14)->comun()->create();

        $this->comoUsuario($this->admin)
            ->getJson(self::USUARIOS.'?por_pagina=5&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_filtra_por_texto_estado_y_rol(): void
    {
        $this->crearComun('Juan Alberto', 'Piguave Loor', '1203574901');
        $this->crearComun('Ana María', 'Zambrano Mora', '0918273645')->update(['status' => 'BLOQUEADO']);
        $this->crearComun('Luis', 'Cedeño Vera', '1309876543');
        $this->comoUsuario($this->admin);

        $this->getJson(self::USUARIOS.'?buscar=PIGUAVE')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.persona.apellidos', 'Piguave Loor');
        $this->getJson(self::USUARIOS.'?buscar=0918')->assertJsonCount(1, 'data');
        $this->getJson(self::USUARIOS.'?estado=BLOQUEADO')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.persona.nombres', 'Ana María');
        $this->getJson(self::USUARIOS.'?rol=ADMINISTRADOR')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_name', 'Admin2026');
    }

    public function test_ordena_por_la_columna_y_direccion_indicadas(): void
    {
        $this->crearComun('Ana', 'Zambrano Mora', '0918273645');
        $this->crearComun('Beto', 'Alvarado Mera', '0912345678');
        $this->comoUsuario($this->admin);

        $apellidos = $this->getJson(self::USUARIOS.'?rol=USUARIO&orden=apellidos&direccion=desc')
            ->assertOk()
            ->json('data.*.persona.apellidos');

        $this->assertSame(['Zambrano Mora', 'Alvarado Mera'], $apellidos);
    }

    public function test_solo_acepta_columnas_de_orden_permitidas(): void
    {
        $this->comoUsuario($this->admin)->getJson(self::USUARIOS.'?orden=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['orden'], 'errores');
    }

    public function test_la_busqueda_trata_los_comodines_como_texto(): void
    {
        Usuario::factory()->count(3)->comun()->create();

        $this->comoUsuario($this->admin)->getJson(self::USUARIOS.'?buscar=%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_el_listado_no_hace_consultas_n_mas_1(): void
    {
        $token = $this->tokenDe($this->admin);
        Usuario::factory()->count(3)->comun()->create();
        $pocos = $this->contarConsultas(fn () => $this->withToken($token)->getJson(self::USUARIOS.'?por_pagina=50')->assertOk());

        Usuario::factory()->count(12)->comun()->create();
        $muchos = $this->contarConsultas(fn () => $this->withToken($token)->getJson(self::USUARIOS.'?por_pagina=50')->assertOk());

        $this->assertSame($pocos, $muchos);
    }

    public function test_el_administrador_ve_a_otros_administradores_pero_no_puede_modificarlos(): void
    {
        $otroAdmin = Usuario::factory()->administrador()->create();
        $this->comoUsuario($this->admin);

        $this->getJson(self::USUARIOS."/{$otroAdmin->id_usuario}")
            ->assertOk()
            ->assertJsonPath('data.es_administrador', true)
            ->assertJsonPath('data.permisos', [
                'editar' => false,
                'eliminar' => false,
                'desbloquear' => false,
                'revocar_sesion' => false,
                'generar_enlace' => false,
            ]);

        $this->patchJson(self::USUARIOS."/{$otroAdmin->id_usuario}", ['nombres' => 'Otro'])->assertForbidden();
        $this->deleteJson(self::USUARIOS."/{$otroAdmin->id_usuario}")->assertForbidden();
    }

    public function test_el_administrador_edita_los_datos_de_un_usuario_comun_y_queda_auditado(): void
    {
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');

        $this->comoUsuario($this->admin)->patchJson(self::USUARIOS."/{$usuario->id_usuario}", [
            'nombres' => 'Juan Alberto',
            'identificacion' => '1203574902',
            'user_name' => 'JAPiguave03',
        ])
            ->assertOk()
            ->assertJsonPath('data.persona.nombres', 'Juan Alberto')
            ->assertJsonPath('data.persona.identificacion', '1203574902')
            ->assertJsonPath('data.user_name', 'JAPiguave03')
            ->assertJsonPath('data.permisos.editar', true);

        $auditoria = Auditoria::query()->where('accion', AccionAuditoria::UsuarioActualizado)->sole();
        $this->assertEqualsCanonicalizing(['nombres', 'identificacion', 'user_name'], $auditoria->datos['campos']);
        $this->assertSame('Juan', $auditoria->datos['antes']['nombres']);
    }

    public function test_el_correo_el_estado_y_el_rol_no_se_cambian_por_esta_via(): void
    {
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');
        $correo = $usuario->mail;

        $this->comoUsuario($this->admin)->patchJson(self::USUARIOS."/{$usuario->id_usuario}", [
            'nombres' => 'Pedro Pablo',
            'mail' => 'otro@mail.com',
            'status' => 'BLOQUEADO',
            'roles' => ['ADMINISTRADOR'],
        ])->assertOk();

        $usuario->refresh()->load('roles');
        $this->assertSame($correo, $usuario->mail, 'El correo se genera una sola vez');
        $this->assertSame('ACTIVO', $usuario->status->value);
        $this->assertFalse($usuario->esAdministrador());
    }

    public function test_si_el_administrador_cambia_la_contrasena_se_revoca_la_sesion_del_usuario(): void
    {
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');
        $tokenUsuario = $this->tokenDe($usuario);

        $this->comoUsuario($this->admin)->patchJson(self::USUARIOS."/{$usuario->id_usuario}", [
            'password' => 'Nueva#Clave2026',
            'password_confirmation' => 'Nueva#Clave2026',
        ])->assertOk();

        $this->withToken($tokenUsuario)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REVOCADA');
        $this->iniciarSesion($usuario, 'Nueva#Clave2026')->assertOk();
    }

    public function test_eliminar_es_logico_y_revoca_la_sesion(): void
    {
        $usuario = $this->crearComun('Juan', 'Piguave Loor', '1203574901');
        $tokenUsuario = $this->tokenDe($usuario);
        $this->comoUsuario($this->admin);

        $this->deleteJson(self::USUARIOS."/{$usuario->id_usuario}")->assertNoContent();

        $this->assertSoftDeleted('usuarios', ['id_usuario' => $usuario->id_usuario]);
        $this->assertSoftDeleted('persona', ['id_persona' => $usuario->id_persona]);
        $this->assertSame(MotivoCierreSesion::Revocada, $usuario->sesiones()->sole()->motivo_cierre);
        $this->assertTrue(Auditoria::query()->where('accion', AccionAuditoria::UsuarioEliminado)->exists());

        $this->getJson(self::USUARIOS.'?buscar=piguave')->assertJsonCount(0, 'data');
        $this->getJson(self::USUARIOS."/{$usuario->id_usuario}")->assertNotFound();
        $this->withToken($tokenUsuario)->getJson('/api/v1/auth/sesion')->assertUnauthorized();
        $this->iniciarSesion($usuario)->assertUnauthorized();
    }

    public function test_el_administrador_no_puede_eliminarse_a_si_mismo(): void
    {
        $this->comoUsuario($this->admin)
            ->deleteJson(self::USUARIOS."/{$this->admin->id_usuario}")
            ->assertForbidden();
    }

    public function test_un_usuario_comun_no_accede_a_la_gestion_de_otros_usuarios(): void
    {
        $comun = $this->crearComun('Juan', 'Piguave Loor', '1203574901');
        $otro = $this->crearComun('Ana', 'Zambrano Mora', '0918273645');
        $this->comoUsuario($comun);

        $this->getJson(self::USUARIOS)->assertForbidden();
        $this->postJson(self::USUARIOS, $this->datosValidos(['identificacion' => '1309876543']))->assertForbidden();
        $this->getJson(self::USUARIOS."/{$otro->id_usuario}")->assertForbidden();
        $this->patchJson(self::USUARIOS."/{$otro->id_usuario}", ['nombres' => 'X'])->assertForbidden();
        $this->deleteJson(self::USUARIOS."/{$otro->id_usuario}")->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson(self::USUARIOS)->assertUnauthorized();
    }

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombres' => 'Juan Alberto',
            'apellidos' => 'Piguave Loor',
            'identificacion' => '1203574901',
            'fecha_nacimiento' => '1990-05-14',
        ], $cambios);
    }

    private function tokenDelEnlace(string $enlace): string
    {
        parse_str((string) parse_url($enlace, PHP_URL_QUERY), $parametros);

        return $parametros['token'];
    }

    private function crearComun(string $nombres, string $apellidos, string $identificacion): Usuario
    {
        return Usuario::factory()
            ->comun()
            ->for(Persona::factory()->state(compact('nombres', 'apellidos', 'identificacion')))
            ->create();
    }

    private function contarConsultas(callable $accion): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $accion();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}

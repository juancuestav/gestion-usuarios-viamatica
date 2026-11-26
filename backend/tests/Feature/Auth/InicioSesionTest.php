<?php

namespace Tests\Feature\Auth;

use App\Enums\MotivoCierreSesion;
use App\Models\Sesion;
use App\Models\Usuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class InicioSesionTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const LOGIN = '/api/v1/auth/login';

    public function test_ingresa_con_su_usuario_y_recibe_la_sesion_en_una_cookie_http_only(): void
    {
        $usuario = Usuario::factory()->create(['user_name' => 'JPiguave01']);

        $respuesta = $this->postJson(self::LOGIN, [
            'identificador' => 'JPiguave01',
            'password' => UsuarioFactory::PASSWORD,
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('data.usuario.user_name', 'JPiguave01')
            ->assertJsonStructure(['data' => [
                'token',
                'sesion' => ['fecha_ingreso', 'expira_en', 'ip'],
                'usuario' => ['id', 'user_name', 'mail', 'status', 'persona', 'roles'],
            ]]);

        $cookie = $respuesta->getCookie('sesion', false);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('strict', $cookie->getSameSite());
        $this->assertSame('/api', $cookie->getPath());
        $this->assertSame($respuesta->json('data.token'), $cookie->getValue());

        $this->assertTrue($usuario->fresh()->session_active);
        $this->assertDatabaseHas('intentos_login', ['id_usuario' => $usuario->id_usuario, 'resultado' => 'EXITOSO']);
    }

    public function test_ingresa_con_su_correo_sin_distinguir_mayusculas(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com']);

        $this->postJson(self::LOGIN, [
            'identificador' => 'JPiguaveL@Mail.com',
            'password' => UsuarioFactory::PASSWORD,
        ])->assertOk()->assertJsonPath('data.usuario.mail', 'jpiguavel@mail.com');
    }

    public function test_el_usuario_no_distingue_mayusculas_al_ingresar(): void
    {
        Usuario::factory()->create(['user_name' => 'JPiguave01']);

        $this->postJson(self::LOGIN, [
            'identificador' => 'jpiguave01',
            'password' => UsuarioFactory::PASSWORD,
        ])->assertOk();
    }

    public function test_el_token_se_guarda_solo_como_hash(): void
    {
        $usuario = Usuario::factory()->create();

        $token = $this->tokenDe($usuario);

        $this->assertDatabaseMissing('sessions', ['token_hash' => $token]);
        $this->assertDatabaseHas('sessions', ['token_hash' => hash('sha256', $token)]);
    }

    public function test_una_contrasena_incorrecta_responde_401_y_registra_el_intento(): void
    {
        $usuario = Usuario::factory()->create();

        $this->iniciarSesion($usuario, 'Incorrecta#1')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS')
            ->assertJsonPath('mensaje', 'Usuario, correo o contraseña incorrectos.');

        $this->assertDatabaseHas('intentos_login', [
            'id_usuario' => $usuario->id_usuario,
            'resultado' => 'CREDENCIALES_INVALIDAS',
        ]);
        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_un_usuario_inexistente_recibe_la_misma_respuesta_que_una_contrasena_incorrecta(): void
    {
        $usuario = Usuario::factory()->create();

        $inexistente = $this->postJson(self::LOGIN, ['identificador' => 'NoExiste2026', 'password' => 'Incorrecta#1']);
        $incorrecta = $this->iniciarSesion($usuario, 'Incorrecta#1');

        $this->assertSame($inexistente->status(), $incorrecta->status());
        $this->assertSame(
            collect($inexistente->json())->except('referencia')->all(),
            collect($incorrecta->json())->except('referencia')->all(),
        );

        // El intento contra una cuenta inexistente se registra sin el identificador tecleado
        $this->assertDatabaseHas('intentos_login', ['id_usuario' => null, 'resultado' => 'CREDENCIALES_INVALIDAS']);
    }

    public function test_una_cuenta_eliminada_no_puede_ingresar(): void
    {
        $usuario = Usuario::factory()->create();
        $usuario->delete();

        $this->iniciarSesion($usuario)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS');
    }

    public function test_con_una_sesion_activa_un_segundo_ingreso_responde_409_y_la_primera_sigue_vigente(): void
    {
        $usuario = Usuario::factory()->create();
        $primerToken = $this->tokenDe($usuario);

        $this->iniciarSesion($usuario)
            ->assertConflict()
            ->assertJsonPath('codigo', 'SESION_ACTIVA')
            ->assertJsonStructure(['datos' => ['sesion' => ['fecha_ingreso', 'ip']]]);

        $this->assertDatabaseHas('intentos_login', ['id_usuario' => $usuario->id_usuario, 'resultado' => 'SESION_ACTIVA']);
        $this->withToken($primerToken)->getJson('/api/v1/auth/sesion')->assertOk();
        $this->assertDatabaseCount('sessions', 1);
    }

    public function test_al_forzar_el_ingreso_se_reemplaza_la_sesion_anterior(): void
    {
        $usuario = Usuario::factory()->create();
        $primerToken = $this->tokenDe($usuario);

        $segundoToken = $this->iniciarSesion($usuario, forzar: true)->assertOk()->json('data.token');

        [$anterior, $nueva] = Sesion::query()->orderBy('id_session')->get();
        $this->assertSame(MotivoCierreSesion::Reemplazada, $anterior->motivo_cierre);
        $this->assertEquals($nueva->fecha_ingreso, $anterior->fecha_cierre);

        $this->withToken($primerToken)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REEMPLAZADA');

        $this->withToken($segundoToken)->getJson('/api/v1/auth/sesion')->assertOk();
        $this->assertTrue($usuario->fresh()->session_active);
    }

    public function test_la_sesion_actual_devuelve_el_usuario_y_la_expiracion(): void
    {
        $usuario = Usuario::factory()->comun()->create();

        $this->comoUsuario($usuario)
            ->getJson('/api/v1/auth/sesion')
            ->assertOk()
            ->assertJsonPath('data.usuario.id', $usuario->id_usuario)
            ->assertJsonPath('data.usuario.roles', ['USUARIO'])
            ->assertJsonStructure(['data' => ['sesion' => ['fecha_ingreso', 'expira_en']]]);
    }

    public function test_al_cerrar_sesion_el_token_deja_de_servir(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->tokenDe($usuario);

        $respuesta = $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertTrue($respuesta->getCookie('sesion', false)->isCleared());
        $this->assertSame(MotivoCierreSesion::Logout, Sesion::sole()->motivo_cierre);
        $this->assertFalse($usuario->fresh()->session_active);

        $this->withToken($token)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'NO_AUTENTICADO');
    }

    public function test_con_cookie_las_solicitudes_que_modifican_datos_exigen_la_cabecera_ajax(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->tokenDe($usuario);

        // Las solicitudes JSON de prueba solo envían cookies con credenciales, como fetch con credentials: 'include'
        $this->withCredentials();

        $this->withUnencryptedCookie('sesion', $token)->getJson('/api/v1/auth/sesion')->assertOk();
        $this->withUnencryptedCookie('sesion', $token)->postJson('/api/v1/auth/logout')->assertForbidden();

        $this->withUnencryptedCookie('sesion', $token)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'NO_AUTENTICADO');
    }

    public function test_los_campos_son_obligatorios(): void
    {
        $this->postJson(self::LOGIN, [])
            ->assertUnprocessable()
            ->assertJsonPath('errores.identificador.0', 'El campo usuario o correo es obligatorio.')
            ->assertJsonPath('errores.password.0', 'El campo contraseña es obligatorio.');
    }

    public function test_el_exceso_de_intentos_desde_la_misma_ip_responde_429(): void
    {
        config(['seguridad.login.limite_por_minuto' => 2]);
        $usuario = Usuario::factory()->create();

        $this->iniciarSesion($usuario, 'Incorrecta#1')->assertUnauthorized();
        $this->iniciarSesion($usuario, 'Incorrecta#1')->assertUnauthorized();
        $this->iniciarSesion($usuario, 'Incorrecta#1')
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'DEMASIADAS_SOLICITUDES');
    }

    public function test_las_respuestas_de_la_api_llevan_cabeceras_de_seguridad(): void
    {
        $this->getJson('/api/v1/auth/sesion')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }
}

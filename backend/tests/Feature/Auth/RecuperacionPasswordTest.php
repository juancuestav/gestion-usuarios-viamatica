<?php

namespace Tests\Feature\Auth;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Mail\EnlaceRecuperacion;
use App\Models\Auditoria;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class RecuperacionPasswordTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const RECUPERAR = '/api/v1/auth/recuperar';

    private const RESTABLECER = '/api/v1/auth/restablecer';

    private const NUEVA = 'Nueva#Clave2026';

    private const MENSAJE_GENERICO = 'Si los datos corresponden a una cuenta registrada, recibirá un correo con las instrucciones para restablecer su contraseña.';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        // El correo se envía después de responder; en las pruebas se ejecuta de inmediato
        $this->withoutDefer();
        $this->travelTo('2026-11-25 10:00:00');
    }

    public function test_al_solicitar_con_el_usuario_se_envia_un_enlace_de_un_solo_uso(): void
    {
        $usuario = Usuario::factory()->create(['user_name' => 'JPiguave01', 'mail' => 'jpiguavel@mail.com']);

        $this->postJson(self::RECUPERAR, ['identificador' => 'JPiguave01'])
            ->assertStatus(202)
            ->assertExactJson(['mensaje' => self::MENSAJE_GENERICO]);

        $token = $this->tokenEnviadoA('jpiguavel@mail.com');

        $registro = TokenRecuperacion::sole();
        $this->assertSame($usuario->id_usuario, $registro->id_usuario);
        $this->assertSame(hash('sha256', $token), $registro->token_hash);
        $this->assertSame('2026-11-25 10:30:00', $registro->expira_en->format('Y-m-d H:i:s'));
    }

    public function test_tambien_se_puede_solicitar_con_el_correo(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com']);

        $this->postJson(self::RECUPERAR, ['identificador' => 'JPiguavel@Mail.com'])->assertStatus(202);

        Mail::assertSent(EnlaceRecuperacion::class, fn (EnlaceRecuperacion $correo) => $correo->hasTo('jpiguavel@mail.com'));
    }

    public function test_un_identificador_inexistente_recibe_la_misma_respuesta_y_no_se_envia_nada(): void
    {
        $existente = Usuario::factory()->create();
        $eliminado = Usuario::factory()->create();
        $eliminado->delete();

        $respuestas = collect(['NoExiste2026', $eliminado->user_name, $existente->user_name])
            ->map(fn (string $identificador) => $this->postJson(self::RECUPERAR, ['identificador' => $identificador]))
            ->map(fn ($respuesta) => [$respuesta->status(), $respuesta->json('mensaje')]);

        $this->assertCount(1, $respuestas->unique());
        Mail::assertSentCount(1);
        $this->assertSame(1, TokenRecuperacion::count());
    }

    public function test_con_el_enlace_se_restablece_la_contrasena_y_se_cierra_la_sesion_abierta(): void
    {
        $usuario = Usuario::factory()->create();
        $tokenSesion = $this->tokenDe($usuario);
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);

        $this->postJson(self::RESTABLECER, [
            'token' => $this->tokenEnviadoA($usuario->mail),
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ])->assertOk()->assertJsonPath('mensaje', 'Su contraseña fue restablecida. Ya puede ingresar con la nueva contraseña.');

        $this->withToken($tokenSesion)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REVOCADA');
        $this->assertSame(MotivoCierreSesion::Revocada, $usuario->sesiones()->sole()->motivo_cierre);

        $this->iniciarSesion($usuario)->assertUnauthorized();
        $this->iniciarSesion($usuario, self::NUEVA)->assertOk();
    }

    public function test_el_restablecimiento_queda_auditado_sin_la_contrasena(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);

        $this->postJson(self::RESTABLECER, [
            'token' => $this->tokenEnviadoA($usuario->mail),
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ])->assertOk();

        $auditoria = Auditoria::sole();
        $this->assertSame(AccionAuditoria::ContrasenaRestablecida, $auditoria->accion);
        $this->assertStringNotContainsString(self::NUEVA, $auditoria->getRawOriginal('datos'));
    }

    public function test_el_enlace_es_de_un_solo_uso(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);
        $datos = ['token' => $this->tokenEnviadoA($usuario->mail), 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA];

        $this->postJson(self::RESTABLECER, $datos)->assertOk();

        $this->postJson(self::RESTABLECER, $datos)
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'TOKEN_INVALIDO');
    }

    public function test_el_enlace_vence_a_los_treinta_minutos(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);

        $this->travel(31)->minutes();

        $this->postJson(self::RESTABLECER, [
            'token' => $this->tokenEnviadoA($usuario->mail),
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'TOKEN_INVALIDO');
    }

    public function test_una_nueva_solicitud_invalida_el_enlace_anterior(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);
        $primero = $this->tokenEnviadoA($usuario->mail);

        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);

        $this->postJson(self::RESTABLECER, [
            'token' => $primero,
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'TOKEN_INVALIDO');
    }

    public function test_la_nueva_contrasena_debe_cumplir_las_reglas_y_coincidir_con_la_confirmacion(): void
    {
        $this->postJson(self::RESTABLECER, [
            'token' => 'cualquiera',
            'password' => 'corta 1',
            'password_confirmation' => 'otra',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errores.password', [
                'La contraseña debe tener al menos 8 caracteres.',
                'La contraseña debe tener al menos una letra mayúscula.',
                'La contraseña debe tener al menos un signo, por ejemplo # $ % & *.',
                'La contraseña no debe contener espacios.',
                'La confirmación de contraseña no coincide.',
            ]);
    }

    public function test_restablecer_la_contrasena_no_desbloquea_la_cuenta(): void
    {
        $usuario = Usuario::factory()->bloqueado()->create();
        $this->postJson(self::RECUPERAR, ['identificador' => $usuario->user_name]);

        $this->postJson(self::RESTABLECER, [
            'token' => $this->tokenEnviadoA($usuario->mail),
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ])->assertOk();

        $this->assertSame(EstadoUsuario::Bloqueado, $usuario->fresh()->status);
        $this->iniciarSesion($usuario, self::NUEVA)->assertStatus(423);
    }

    public function test_una_cuenta_inactiva_no_recibe_el_enlace_de_recuperacion(): void
    {
        $usuario = Usuario::factory()->comun()->create(['status' => 'INACTIVO']);

        $this->postJson('/api/v1/auth/recuperar', ['identificador' => $usuario->user_name])
            ->assertStatus(202)
            ->assertJsonPath('mensaje', self::MENSAJE_GENERICO);

        Mail::assertNothingSent();
    }

    private function tokenEnviadoA(string $correo): string
    {
        $enviado = Mail::sent(EnlaceRecuperacion::class, fn (EnlaceRecuperacion $mail) => $mail->hasTo($correo))->last();
        $this->assertNotNull($enviado, "No se envió el enlace a {$correo}");

        parse_str((string) parse_url($enviado->url, PHP_URL_QUERY), $parametros);

        return $parametros['token'];
    }
}

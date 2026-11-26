<?php

namespace Tests\Feature\Auth;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Models\Auditoria;
use App\Models\IntentoLogin;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class BloqueoCuentaTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const INCORRECTA = 'Incorrecta#1';

    public function test_el_tercer_intento_fallido_consecutivo_bloquea_la_cuenta(): void
    {
        $usuario = Usuario::factory()->create();

        $this->iniciarSesion($usuario, self::INCORRECTA)->assertUnauthorized();
        $this->iniciarSesion($usuario, self::INCORRECTA)->assertUnauthorized();
        $this->assertSame(EstadoUsuario::Activo, $usuario->fresh()->status);
        $this->assertSame(2, $usuario->fresh()->intentos_fallidos);

        // El tercer intento responde igual que los anteriores: no revela el bloqueo
        $this->iniciarSesion($usuario, self::INCORRECTA)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS');

        $this->assertSame(EstadoUsuario::Bloqueado, $usuario->fresh()->status);

        $auditoria = Auditoria::sole();
        $this->assertSame(AccionAuditoria::CuentaBloqueada, $auditoria->accion);
        $this->assertNull($auditoria->id_usuario, 'El bloqueo lo origina el sistema');
        $this->assertSame($usuario->id_usuario, $auditoria->id_entidad);
    }

    public function test_con_la_cuenta_bloqueada_solo_la_contrasena_correcta_revela_el_bloqueo(): void
    {
        $usuario = Usuario::factory()->bloqueado()->create();

        $this->iniciarSesion($usuario)
            ->assertStatus(423)
            ->assertJsonPath('codigo', 'CUENTA_BLOQUEADA');

        $this->iniciarSesion($usuario, self::INCORRECTA)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS');

        $this->assertSame(2, IntentoLogin::query()->where('resultado', 'CUENTA_BLOQUEADA')->count());
        $this->assertSame(3, $usuario->fresh()->intentos_fallidos, 'Bloqueada, el contador ya no avanza');
        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_un_ingreso_correcto_reinicia_el_contador(): void
    {
        $usuario = Usuario::factory()->create();

        $this->iniciarSesion($usuario, self::INCORRECTA);
        $this->iniciarSesion($usuario, self::INCORRECTA);
        $token = $this->tokenDe($usuario);
        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->iniciarSesion($usuario, self::INCORRECTA);
        $this->iniciarSesion($usuario, self::INCORRECTA);

        $this->assertSame(EstadoUsuario::Activo, $usuario->fresh()->status);
    }

    public function test_la_contrasena_correcta_reinicia_el_contador_aunque_haya_otra_sesion_activa(): void
    {
        $usuario = Usuario::factory()->create();
        $this->tokenDe($usuario);

        $this->iniciarSesion($usuario, self::INCORRECTA);
        $this->iniciarSesion($usuario, self::INCORRECTA);
        $this->iniciarSesion($usuario)->assertConflict();

        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    public function test_al_bloquearse_la_cuenta_se_cierra_su_sesion_activa(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->tokenDe($usuario);

        foreach (range(1, 3) as $ignorado) {
            $this->iniciarSesion($usuario, self::INCORRECTA);
        }

        $this->withToken($token)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REVOCADA');

        $this->assertSame(MotivoCierreSesion::Revocada, $usuario->sesiones()->sole()->motivo_cierre);
        $this->assertFalse($usuario->fresh()->session_active);
    }

    public function test_una_cuenta_bloqueada_por_fuera_de_la_aplicacion_pierde_su_sesion(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->tokenDe($usuario);

        DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)->update(['status' => 'BLOQUEADO']);

        $this->withToken($token)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REVOCADA');
    }

    public function test_el_comando_de_consola_desbloquea_la_cuenta_y_lo_audita(): void
    {
        $admin = Usuario::factory()->administrador()->bloqueado()->create(['user_name' => 'Admin2026']);

        $this->artisan('usuarios:desbloquear', ['usuario' => 'admin2026'])
            ->expectsOutputToContain('desbloqueada')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertSame(EstadoUsuario::Activo, $admin->status);
        $this->assertSame(0, $admin->intentos_fallidos);

        $auditoria = Auditoria::sole();
        $this->assertSame(AccionAuditoria::CuentaDesbloqueada, $auditoria->accion);
        $this->assertSame('consola', $auditoria->datos['origen']);

        $this->iniciarSesion($admin)->assertOk();
    }

    public function test_el_comando_informa_si_la_cuenta_no_existe(): void
    {
        $this->artisan('usuarios:desbloquear', ['usuario' => 'NoExiste2026'])
            ->expectsOutputToContain('No existe')
            ->assertFailed();
    }
}

<?php

namespace Tests\Feature\Usuarios;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Models\Auditoria;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class AccionesAdministrativasTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->admin = Usuario::factory()->administrador()->create();
    }

    public function test_el_administrador_desbloquea_a_un_usuario_comun(): void
    {
        $usuario = Usuario::factory()->comun()->bloqueado()->create();

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$usuario->id_usuario}/desbloquear")
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVO')
            ->assertJsonPath('data.intentos_fallidos', 0);

        $auditoria = Auditoria::query()->where('accion', AccionAuditoria::CuentaDesbloqueada)->sole();
        $this->assertSame($this->admin->id_usuario, $auditoria->id_usuario);
        $this->assertSame('api', $auditoria->datos['origen']);

        $this->iniciarSesion($usuario)->assertOk();
    }

    public function test_desbloquear_una_cuenta_que_no_esta_bloqueada_responde_409(): void
    {
        $usuario = Usuario::factory()->comun()->create();

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$usuario->id_usuario}/desbloquear")
            ->assertConflict()
            ->assertJsonPath('codigo', 'NO_APLICA')
            ->assertJsonPath('mensaje', 'La cuenta no está bloqueada.');
    }

    public function test_un_administrador_no_desbloquea_a_otro_administrador(): void
    {
        $otroAdmin = Usuario::factory()->administrador()->bloqueado()->create();

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$otroAdmin->id_usuario}/desbloquear")
            ->assertForbidden();

        $this->assertSame(EstadoUsuario::Bloqueado, $otroAdmin->fresh()->status);
    }

    public function test_un_usuario_comun_no_puede_desbloquear_ni_revocar(): void
    {
        $comun = Usuario::factory()->comun()->create();
        $otro = Usuario::factory()->comun()->bloqueado()->create();
        $this->comoUsuario($comun);

        $this->postJson("/api/v1/usuarios/{$otro->id_usuario}/desbloquear")->assertForbidden();
        $this->postJson("/api/v1/usuarios/{$otro->id_usuario}/revocar-sesion")->assertForbidden();
    }

    public function test_el_administrador_revoca_la_sesion_activa_de_un_usuario(): void
    {
        $usuario = Usuario::factory()->comun()->create();
        $tokenUsuario = $this->tokenDe($usuario);

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$usuario->id_usuario}/revocar-sesion")
            ->assertOk()
            ->assertJsonPath('data.sesion_activa', false);

        $this->withToken($tokenUsuario)->getJson('/api/v1/auth/sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_REVOCADA');

        $this->assertSame(MotivoCierreSesion::Revocada, $usuario->sesiones()->sole()->motivo_cierre);
        $this->assertFalse($usuario->fresh()->session_active);
        $this->assertTrue(Auditoria::query()->where('accion', AccionAuditoria::SesionRevocada)->exists());
    }

    public function test_revocar_cuando_no_hay_sesion_activa_responde_409(): void
    {
        $usuario = Usuario::factory()->comun()->create();

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$usuario->id_usuario}/revocar-sesion")
            ->assertConflict()
            ->assertJsonPath('mensaje', 'El usuario no tiene una sesión activa.');
    }

    public function test_un_administrador_no_revoca_la_sesion_de_otro_administrador(): void
    {
        $otroAdmin = Usuario::factory()->administrador()->create();
        $this->tokenDe($otroAdmin);

        $this->comoUsuario($this->admin)
            ->postJson("/api/v1/usuarios/{$otroAdmin->id_usuario}/revocar-sesion")
            ->assertForbidden();
    }

    public function test_el_listado_informa_que_acciones_permite_cada_fila(): void
    {
        Usuario::factory()->comun()->bloqueado()->create();

        $filas = collect($this->comoUsuario($this->admin)->getJson('/api/v1/usuarios')->assertOk()->json('data'))
            ->keyBy(fn (array $fila) => $fila['es_administrador'] ? 'admin' : 'comun');

        $this->assertTrue($filas['comun']['permisos']['desbloquear']);
        $this->assertFalse($filas['admin']['permisos']['desbloquear']);
        $this->assertFalse($filas['admin']['permisos']['eliminar']);
    }
}

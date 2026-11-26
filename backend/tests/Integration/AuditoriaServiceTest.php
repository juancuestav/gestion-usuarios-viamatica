<?php

namespace Tests\Integration;

use App\Enums\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\Usuario;
use App\Services\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_la_accion_con_su_actor_entidad_y_fecha(): void
    {
        $this->travelTo('2026-11-25 15:30:00');
        $admin = Usuario::factory()->administrador()->create();
        $afectado = Usuario::factory()->create();

        app(AuditoriaService::class)->registrar(
            AccionAuditoria::CuentaDesbloqueada,
            'usuarios',
            $afectado->id_usuario,
            ['antes' => ['status' => 'BLOQUEADO'], 'despues' => ['status' => 'ACTIVO']],
            $admin,
        );

        $registro = Auditoria::sole();
        $this->assertSame(AccionAuditoria::CuentaDesbloqueada, $registro->accion);
        $this->assertSame($admin->id_usuario, $registro->id_usuario);
        $this->assertSame($afectado->id_usuario, $registro->id_entidad);
        $this->assertSame('2026-11-25 15:30:00', $registro->fecha->format('Y-m-d H:i:s'));
        $this->assertSame(['antes' => ['status' => 'BLOQUEADO'], 'despues' => ['status' => 'ACTIVO']], $registro->datos);
    }

    public function test_nunca_guarda_campos_fuera_de_la_lista_blanca(): void
    {
        $usuario = Usuario::factory()->create();

        app(AuditoriaService::class)->registrar(
            AccionAuditoria::UsuarioActualizado,
            'usuarios',
            $usuario->id_usuario,
            [
                'antes' => ['nombres' => 'Juan', 'password' => '$argon2id$hash-anterior'],
                'despues' => ['nombres' => 'Juan Alberto', 'password' => 'Clave#Nueva1', 'token' => 'abc'],
                'campos' => ['nombres', 'password'],
            ],
        );

        $crudo = Auditoria::sole()->getRawOriginal('datos');
        $this->assertStringNotContainsString('argon2id', $crudo);
        $this->assertStringNotContainsString('Clave#Nueva1', $crudo);
        $this->assertStringNotContainsString('abc', $crudo);
        // jsonb normaliza el orden de las claves: se compara sin depender del orden
        $this->assertEquals(
            ['antes' => ['nombres' => 'Juan'], 'despues' => ['nombres' => 'Juan Alberto'], 'campos' => ['nombres', 'password']],
            Auditoria::sole()->datos,
        );
    }

    public function test_una_accion_del_sistema_queda_sin_actor(): void
    {
        $usuario = Usuario::factory()->create();

        app(AuditoriaService::class)->registrarDelSistema(AccionAuditoria::CuentaBloqueada, 'usuarios', $usuario->id_usuario);

        $registro = Auditoria::sole();
        $this->assertNull($registro->id_usuario);
        $this->assertNull($registro->datos);
    }
}

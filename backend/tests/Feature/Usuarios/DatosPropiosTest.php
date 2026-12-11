<?php

namespace Tests\Feature\Usuarios;

use App\Enums\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\Persona;
use App\Models\Usuario;
use Database\Factories\UsuarioFactory;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class DatosPropiosTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->usuario = Usuario::factory()->comun()
            ->for(Persona::factory()->state([
                'nombres' => 'Juan',
                'apellidos' => 'Piguave Loor',
                'identificacion' => '1203574901',
                'fecha_nacimiento' => '1990-05-14',
            ]))
            ->create(['user_name' => 'JPiguave01', 'mail' => 'jpiguavel@mail.com']);
    }

    public function test_el_usuario_comun_ve_sus_propios_datos_y_sus_permisos(): void
    {
        $this->comoUsuario($this->usuario)
            ->getJson($this->ruta())
            ->assertOk()
            ->assertJsonPath('data.user_name', 'JPiguave01')
            ->assertJsonPath('data.permisos', [
                'editar' => true,
                'eliminar' => false,
                'desbloquear' => false,
                'revocar_sesion' => false,
                'generar_enlace' => false,
            ]);
    }

    public function test_edita_sus_datos_personales(): void
    {
        $this->comoUsuario($this->usuario)
            ->patchJson($this->ruta(), [
                'nombres' => 'Juan Alberto',
                'apellidos' => 'Piguave Loor',
                'fecha_nacimiento' => '1990-06-01',
            ])
            ->assertOk()
            ->assertJsonPath('data.persona.nombres', 'Juan Alberto')
            ->assertJsonPath('data.persona.fecha_nacimiento', '1990-06-01');

        $auditoria = Auditoria::query()->where('accion', AccionAuditoria::UsuarioActualizado)->sole();
        $this->assertSame($this->usuario->id_usuario, $auditoria->id_usuario);
    }

    public function test_los_campos_no_permitidos_se_ignoran(): void
    {
        $this->comoUsuario($this->usuario)
            ->patchJson($this->ruta(), [
                'nombres' => 'Juan Alberto',
                'identificacion' => '0912345678',
                'user_name' => 'OtroNombre1',
                'mail' => 'otro@mail.com',
                'status' => 'BLOQUEADO',
                'roles' => ['ADMINISTRADOR'],
            ])
            ->assertOk()
            ->assertJsonPath('data.persona.nombres', 'Juan Alberto')
            ->assertJsonPath('data.persona.identificacion', '1203574901')
            ->assertJsonPath('data.user_name', 'JPiguave01')
            ->assertJsonPath('data.mail', 'jpiguavel@mail.com')
            ->assertJsonPath('data.status', 'ACTIVO')
            ->assertJsonPath('data.roles', ['USUARIO']);
    }

    public function test_cambia_su_contrasena_con_la_actual_y_conserva_su_sesion(): void
    {
        $token = $this->tokenDe($this->usuario);

        $this->withToken($token)->patchJson($this->ruta(), [
            'password_actual' => UsuarioFactory::PASSWORD,
            'password' => 'Nueva#Clave2026',
            'password_confirmation' => 'Nueva#Clave2026',
        ])->assertOk();

        $this->withToken($token)->getJson('/api/v1/auth/sesion')->assertOk();
        $this->assertTrue(Auditoria::query()->where('accion', AccionAuditoria::ContrasenaCambiada)->exists());

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->iniciarSesion($this->usuario, 'Nueva#Clave2026')->assertOk();
    }

    public function test_para_cambiar_su_contrasena_debe_ingresar_la_actual(): void
    {
        $this->comoUsuario($this->usuario);

        $this->patchJson($this->ruta(), [
            'password' => 'Nueva#Clave2026',
            'password_confirmation' => 'Nueva#Clave2026',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password_actual'], 'errores');

        $this->patchJson($this->ruta(), [
            'password_actual' => 'Incorrecta#1',
            'password' => 'Nueva#Clave2026',
            'password_confirmation' => 'Nueva#Clave2026',
        ])->assertUnprocessable()->assertJsonPath('errores.password_actual', ['La contraseña actual no es correcta.']);
    }

    public function test_la_nueva_contrasena_cumple_las_reglas(): void
    {
        $this->comoUsuario($this->usuario)
            ->patchJson($this->ruta(), [
                'password_actual' => UsuarioFactory::PASSWORD,
                'password' => 'sinreglas',
                'password_confirmation' => 'sinreglas',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password'], 'errores');
    }

    public function test_el_administrador_edita_su_propia_cuenta_con_las_reglas_del_propietario(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $identificacion = $admin->persona->identificacion;
        $this->comoUsuario($admin);

        $this->patchJson("/api/v1/usuarios/{$admin->id_usuario}", [
            'nombres' => 'Gabriela Fernanda',
            'identificacion' => '0912345678',
        ])
            ->assertOk()
            ->assertJsonPath('data.persona.nombres', 'Gabriela Fernanda')
            ->assertJsonPath('data.persona.identificacion', $identificacion);

        $this->patchJson("/api/v1/usuarios/{$admin->id_usuario}", [
            'password' => 'Nueva#Clave2026',
            'password_confirmation' => 'Nueva#Clave2026',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password_actual'], 'errores');
    }

    private function ruta(): string
    {
        return "/api/v1/usuarios/{$this->usuario->id_usuario}";
    }
}

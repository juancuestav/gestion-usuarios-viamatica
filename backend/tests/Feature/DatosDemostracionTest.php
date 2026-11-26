<?php

namespace Tests\Feature;

use App\Enums\EstadoUsuario;
use App\Models\Sesion;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DatosDemostracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatosDemostracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_las_cuentas_de_demostracion_con_los_correos_del_enunciado(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(28, Usuario::count());
        $this->assertSame('jpiguavel@mail.com', $this->usuario('JPiguave01')->mail);
        $this->assertSame('jpiguavel1@mail.com', $this->usuario('JPiguave02')->mail);
        $this->assertSame('osornoza@mail.com', $this->usuario('OSornoza25')->mail);
        $this->assertTrue($this->usuario('Admin2026')->esAdministrador());
        $this->assertTrue($this->usuario('Soporte2026')->esAdministrador());
        $this->assertFalse($this->usuario('JPiguave01')->esAdministrador());
        $this->assertSame(EstadoUsuario::Bloqueado, $this->usuario('AZambrano03')->status);
    }

    public function test_las_credenciales_documentadas_permiten_ingresar(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([
            'Admin2026' => DatosDemostracionSeeder::PASSWORD_ADMIN,
            'Soporte2026' => DatosDemostracionSeeder::PASSWORD_SOPORTE,
            'JPiguave01' => DatosDemostracionSeeder::PASSWORD_USUARIOS,
        ] as $usuario => $password) {
            $this->postJson('/api/v1/auth/login', ['identificador' => $usuario, 'password' => $password])->assertOk();
        }
    }

    public function test_genera_historial_cerrado_de_los_ultimos_catorce_dias(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Sesion::count());
        $this->assertSame(0, Sesion::query()->vigentes(now())->count());
        $this->assertSame(0, Sesion::query()->where('fecha_ingreso', '<', now()->subDays(15))->count());
        $this->assertGreaterThan(0, DB::table('intentos_login')->whereNull('id_usuario')->count());
    }

    public function test_ejecutar_la_siembra_otra_vez_no_duplica_datos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $antes = [Usuario::count(), Sesion::count(), DB::table('intentos_login')->count(), DB::table('rol_opciones')->count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($antes, [Usuario::count(), Sesion::count(), DB::table('intentos_login')->count(), DB::table('rol_opciones')->count()]);
    }

    private function usuario(string $userName): Usuario
    {
        return Usuario::query()->with('roles')->where('user_name', $userName)->sole();
    }
}

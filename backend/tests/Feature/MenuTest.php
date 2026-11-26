<?php

namespace Tests\Feature;

use App\Enums\NombreRol;
use App\Models\Rol;
use App\Models\RolOpcion;
use App\Models\Usuario;
use Database\Seeders\OpcionMenuSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolSeeder::class, OpcionMenuSeeder::class]);
    }

    public function test_el_administrador_recibe_las_opciones_de_su_rol(): void
    {
        $rutas = $this->comoUsuario(Usuario::factory()->administrador()->create())
            ->getJson('/api/v1/menu')
            ->assertOk()
            ->assertJsonStructure(['data' => [['nombre', 'ruta', 'icono', 'orden']]])
            ->json('data.*.ruta');

        $this->assertContains('/usuarios', $rutas);
        $this->assertNotContains('/mis-datos', $rutas);
    }

    public function test_el_usuario_comun_recibe_solo_las_opciones_de_su_rol(): void
    {
        $rutas = $this->comoUsuario(Usuario::factory()->comun()->create())
            ->getJson('/api/v1/menu')
            ->assertOk()
            ->json('data.*.ruta');

        $this->assertContains('/mis-datos', $rutas);
        $this->assertNotContains('/usuarios', $rutas);
    }

    public function test_el_menu_se_arma_desde_la_base_de_datos_en_el_orden_definido(): void
    {
        $opcion = RolOpcion::create(['nombre_opcion' => 'Ayuda', 'ruta' => '/ayuda', 'icono' => 'circle-help', 'orden' => 1]);
        $opcion->roles()->attach(Rol::query()->where('rol_name', NombreRol::Usuario->value)->value('id_rol'));

        $this->comoUsuario(Usuario::factory()->comun()->create())
            ->getJson('/api/v1/menu')
            ->assertOk()
            ->assertJsonPath('data.0.ruta', '/ayuda')
            ->assertJsonPath('data.0.nombre', 'Ayuda');
    }

    public function test_un_usuario_con_dos_roles_recibe_cada_opcion_una_sola_vez(): void
    {
        $usuario = Usuario::factory()->administrador()->create();
        $usuario->roles()->attach(Rol::query()->where('rol_name', NombreRol::Usuario->value)->value('id_rol'));
        RolOpcion::query()->where('ruta', '/usuarios')->sole()->roles()->syncWithoutDetaching(
            Rol::query()->pluck('id_rol')->all()
        );

        $rutas = $this->comoUsuario($usuario)->getJson('/api/v1/menu')->assertOk()->json('data.*.ruta');

        $this->assertSame(array_unique($rutas), $rutas);
        $this->assertContains('/usuarios', $rutas);
        $this->assertContains('/mis-datos', $rutas);
    }

    public function test_el_seeder_del_menu_se_puede_ejecutar_varias_veces(): void
    {
        $antes = RolOpcion::count();

        $this->seed(OpcionMenuSeeder::class);

        $this->assertSame($antes, RolOpcion::count());
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/v1/menu')->assertUnauthorized();
    }
}

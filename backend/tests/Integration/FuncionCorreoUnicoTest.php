<?php

namespace Tests\Integration;

use App\Models\Usuario;
use App\Services\GeneradorCorreo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FuncionCorreoUnicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_devuelve_la_base_si_el_correo_no_existe(): void
    {
        $this->assertSame('jpiguavel@mail.com', $this->generar('jpiguavel'));
    }

    public function test_si_el_correo_existe_agrega_el_sufijo_1(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com']);

        $this->assertSame('jpiguavel1@mail.com', $this->generar('jpiguavel'));
    }

    public function test_con_sufijos_existentes_usa_el_siguiente_al_mayor(): void
    {
        foreach (['jpiguavel', 'jpiguavel1', 'jpiguavel7'] as $local) {
            Usuario::factory()->create(['mail' => "{$local}@mail.com"]);
        }

        $this->assertSame('jpiguavel8@mail.com', $this->generar('jpiguavel'));
    }

    public function test_no_confunde_bases_que_comparten_el_prefijo(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavelo@mail.com']);
        Usuario::factory()->create(['mail' => 'jpiguavelo1@mail.com']);

        $this->assertSame('jpiguavel@mail.com', $this->generar('jpiguavel'));

        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com']);
        $this->assertSame('jpiguavel1@mail.com', $this->generar('jpiguavel'));
    }

    public function test_cuenta_los_correos_de_usuarios_eliminados(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com'])->delete();

        $this->assertSame('jpiguavel1@mail.com', $this->generar('jpiguavel'));
    }

    public function test_rechaza_una_base_que_no_este_normalizada(): void
    {
        $this->expectException(QueryException::class);

        DB::transaction(fn () => $this->generar("x' OR 1=1"));
    }

    public function test_el_generador_aplica_la_regla_del_enunciado_y_el_dominio_configurado(): void
    {
        Usuario::factory()->create(['mail' => 'jpiguavel@mail.com']);

        $correo = DB::transaction(fn () => app(GeneradorCorreo::class)->generar('Juan Alberto', 'Piguave Loor'));

        $this->assertSame('jpiguavel1@mail.com', $correo);
    }

    private function generar(string $base): string
    {
        return DB::selectOne('SELECT fn_generar_correo_unico(?, ?) AS correo', [$base, 'mail.com'])->correo;
    }
}

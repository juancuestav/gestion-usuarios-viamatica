<?php

namespace Tests\Integration;

use App\Models\Usuario;
use App\Persistencia\ResolvedorUsuarioUnico;
use App\Services\GeneradorUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class ResolvedorUsuarioUnicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_usuarios_con_la_base_devuelve_cero(): void
    {
        $this->assertSame(0, $this->ultimo('JPiguave'));
    }

    public function test_devuelve_el_mayor_sin_distinguir_mayusculas_e_incluyendo_eliminados(): void
    {
        Usuario::factory()->create(['user_name' => 'JPiguave01']);
        Usuario::factory()->create(['user_name' => 'jpiguave07']);
        Usuario::factory()->create(['user_name' => 'JPIGUAVE12'])->delete();

        $this->assertSame(12, $this->ultimo('JPiguave'));
    }

    public function test_no_confunde_bases_que_comparten_el_prefijo(): void
    {
        Usuario::factory()->create(['user_name' => 'JPiguaveL01']);
        Usuario::factory()->create(['user_name' => 'JPiguavel99']);
        Usuario::factory()->create(['user_name' => 'XJPiguave05']);

        $this->assertSame(0, $this->ultimo('JPiguave'));
    }

    public function test_rechaza_una_base_que_no_sean_solo_letras(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->ultimo("x' OR 1=1");
    }

    public function test_el_generador_asigna_el_siguiente_numero(): void
    {
        Usuario::factory()->create(['user_name' => 'JPiguave01']);

        $usuario = DB::transaction(fn () => app(GeneradorUsuario::class)->generar('Juan Alberto', 'Piguave Loor'));

        $this->assertSame('JPiguave02', $usuario);
    }

    private function ultimo(string $base): int
    {
        return DB::transaction(fn () => app(ResolvedorUsuarioUnico::class)->ultimoNumero($base));
    }
}

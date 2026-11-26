<?php

namespace Tests\Unit;

use App\Services\GeneradorCorreo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BaseDeCorreoTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'ejemplo del enunciado' => ['Juan Alberto', 'Piguave Loor', 'jpiguavel'],
            'tildes' => ['José', 'Núñez Ávila', 'jnuneza'],
            'eñe' => ['Ñusta', 'Muñoz Ibáñez', 'nmunozi'],
            'apellido compuesto con partículas' => ['María José', 'De la Torre Vélez', 'mdelatorrev'],
            'partícula del' => ['Luis', 'Del Pozo Mera', 'ldelpozom'],
            'un solo apellido' => ['Ana Lucía', 'Mora', 'amora'],
            'conector y entre apellidos' => ['Juan', 'Pérez y López', 'jperezl'],
            'espacios y mayúsculas' => ['  JUAN   alberto ', '  PIGUAVE   loor ', 'jpiguavel'],
            'apóstrofo' => ['Pedro', "D'Alessandro Pérez", 'pdalessandrop'],
            'apellido con guion' => ['Carlos', 'Pérez-Castro Mora', 'cperezcastrom'],
        ];
    }

    #[DataProvider('casos')]
    public function test_forma_la_base_con_la_inicial_el_primer_apellido_y_la_inicial_del_segundo(
        string $nombres,
        string $apellidos,
        string $esperado,
    ): void {
        $this->assertSame($esperado, GeneradorCorreo::base($nombres, $apellidos));
    }

    public function test_sin_letras_en_el_nombre_o_el_apellido_no_hay_base(): void
    {
        $this->assertNull(GeneradorCorreo::base('123', 'Mora'));
        $this->assertNull(GeneradorCorreo::base('Juan', '--- 45'));
    }
}

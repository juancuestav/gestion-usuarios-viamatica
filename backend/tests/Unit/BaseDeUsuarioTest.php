<?php

namespace Tests\Unit;

use App\Persistencia\ResolvedorUsuarioUnico;
use App\Services\GeneradorUsuario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BaseDeUsuarioTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'ejemplo del enunciado' => ['Juan Alberto', 'Piguave Loor', 'JPiguave'],
            'tildes y eñe' => ['Ñusta', 'Muñoz Ibáñez', 'NMunoz'],
            'apellido compuesto con partículas' => ['María José', 'De la Torre Vélez', 'MDelatorre'],
            'un solo apellido' => ['Ana Lucía', 'Mora', 'AMora'],
            'espacios y mayúsculas' => ['  JUAN   alberto ', '  PIGUAVE   loor ', 'JPiguave'],
            'apellido largo se recorta a 16' => ['Luis', 'Wolfeschlegelsteinhausen Mora', 'LWolfeschlegelst'],
        ];
    }

    #[DataProvider('casos')]
    public function test_forma_la_base_con_la_inicial_y_el_primer_apellido(string $nombres, string $apellidos, string $esperado): void
    {
        $this->assertSame($esperado, GeneradorUsuario::base($nombres, $apellidos));
    }

    public function test_sin_letras_en_el_nombre_o_el_apellido_no_hay_base(): void
    {
        $this->assertNull(GeneradorUsuario::base('123', 'Mora'));
        $this->assertNull(GeneradorUsuario::base('Juan', '--- 45'));
    }

    public static function numeros(): array
    {
        return [
            'primero' => ['Juan Alberto', 'Piguave Loor', 0, 'JPiguave01'],
            'siguiente al mayor' => ['Juan Alberto', 'Piguave Loor', 7, 'JPiguave08'],
            'más de dos dígitos' => ['Juan Alberto', 'Piguave Loor', 99, 'JPiguave100'],
            'base corta se completa hasta 8' => ['Ana', 'Li Paz', 0, 'ALi00001'],
            'base larga llega a 18' => ['Luis', 'Wolfeschlegelsteinhausen', 0, 'LWolfeschlegelst01'],
        ];
    }

    #[DataProvider('numeros')]
    public function test_agrega_el_numero_siguiente_y_cumple_la_regla_del_enunciado(
        string $nombres,
        string $apellidos,
        int $ultimo,
        string $esperado,
    ): void {
        $resolvedor = new class($ultimo) implements ResolvedorUsuarioUnico
        {
            public function __construct(private readonly int $ultimo) {}

            public function ultimoNumero(string $base): int
            {
                return $this->ultimo;
            }
        };

        $usuario = (new GeneradorUsuario($resolvedor))->generar($nombres, $apellidos);

        $this->assertSame($esperado, $usuario);
        $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9]{8,20}$/', $usuario);
    }
}

<?php

namespace App\CargaMasiva;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelReader;

/**
 * Lee un CSV o XLSX y entrega cada fila con las columnas esperadas y los valores
 * como texto. Absorbe las diferencias entre archivos reales:
 * - encabezados con tildes, mayúsculas o espacios ("Contraseña", "Fecha de nacimiento");
 * - CSV de Excel en español, que separa con punto y coma y puede venir en Windows-1252;
 * - fechas como AAAA-MM-DD, DD/MM/AAAA o fecha nativa de Excel (con formato o como número de serie).
 */
class LectorArchivo
{
    private const DELIMITADORES = [';', ',', "\t"];

    private const FORMATOS_DE_FECHA = ['Y-m-d', 'j/n/Y', 'j-n-Y'];

    /** Encabezados equivalentes, ya normalizados. */
    private const ALIAS = ['fecha_de_nacimiento' => 'fecha_nacimiento'];

    public function __construct(private readonly string $ruta, private readonly string $extension) {}

    /**
     * Columnas esperadas que no aparecen en el encabezado.
     *
     * @param  list<string>  $esperadas
     * @return list<string>
     */
    public function columnasFaltantes(array $esperadas): array
    {
        $encabezado = array_map($this->normalizarEncabezado(...), $this->lector()->getHeaders() ?? []);

        return array_values(array_diff($esperadas, $encabezado));
    }

    /**
     * Filas con datos, numeradas como en la hoja (el encabezado es la fila 1).
     * Las filas completamente vacías se ignoran.
     *
     * @return LazyCollection<int, array<string, string>>
     */
    public function filas(): LazyCollection
    {
        return LazyCollection::make(function () {
            $numero = 1;

            foreach ($this->lector()->getRows() as $fila) {
                $numero++;
                $fila = array_map($this->comoTexto(...), $fila);

                if (implode('', $fila) !== '') {
                    yield $numero => $fila;
                }
            }
        });
    }

    private function lector(): SimpleExcelReader
    {
        $lector = SimpleExcelReader::create($this->ruta, $this->extension)
            ->formatHeadersUsing($this->normalizarEncabezado(...));

        if ($this->extension === 'csv') {
            $lector->useDelimiter($this->detectarDelimitador());
        }

        return $lector;
    }

    private function detectarDelimitador(): string
    {
        $archivo = fopen($this->ruta, 'r');
        $primeraLinea = (string) fgets($archivo);
        fclose($archivo);

        $conteos = array_map(fn (string $delimitador) => substr_count($primeraLinea, $delimitador), self::DELIMITADORES);

        return self::DELIMITADORES[array_search(max($conteos), $conteos, true)];
    }

    private function normalizarEncabezado(string $encabezado): string
    {
        $encabezado = str_replace("\u{FEFF}", '', $this->comoUtf8($encabezado));

        $normalizado = Str::of($encabezado)->ascii()->lower()->trim()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();

        return self::ALIAS[$normalizado] ?? $normalizado;
    }

    private function comoTexto(mixed $valor): string
    {
        if ($valor instanceof DateTimeInterface) {
            return $valor->format('Y-m-d');
        }

        if (is_float($valor) && floor($valor) === $valor) {
            $valor = (int) $valor;
        }

        return trim($this->comoUtf8((string) $valor));
    }

    /**
     * Excel guarda los CSV en Windows-1252 si no se elige UTF-8 al exportar.
     */
    private function comoUtf8(string $valor): string
    {
        return mb_check_encoding($valor, 'UTF-8') ? $valor : mb_convert_encoding($valor, 'UTF-8', 'Windows-1252');
    }

    /**
     * Lleva la fecha a AAAA-MM-DD si coincide con un formato aceptado; si no, la
     * deja como está para que la validación informe el error.
     */
    public static function normalizarFecha(string $valor): string
    {
        // Fecha de Excel guardada como número de serie: días desde el 30/12/1899
        if (preg_match('/^\d{1,5}$/', $valor) === 1) {
            return (new DateTimeImmutable('1899-12-30'))->modify("+{$valor} days")->format('Y-m-d');
        }

        foreach (self::FORMATOS_DE_FECHA as $formato) {
            $fecha = DateTimeImmutable::createFromFormat('!'.$formato, $valor);

            // Sin advertencias descarta fechas desbordadas como 31/02/1990; el año de
            // cuatro cifras evita que "92" se interprete como el año 0092
            if ($fecha !== false && DateTimeImmutable::getLastErrors() === false && (int) $fecha->format('Y') >= 1000) {
                return $fecha->format('Y-m-d');
            }
        }

        return $valor;
    }
}

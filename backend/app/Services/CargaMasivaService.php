<?php

namespace App\Services;

use App\CargaMasiva\LectorArchivo;
use App\Enums\AccionAuditoria;
use App\Exceptions\CargaMasivaRechazada;
use App\Models\Persona;
use App\Rules\ReglasUsuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * Alta de usuarios desde un CSV o XLSX.
 *
 * Persistencia: cada fila se crea en su propia transacción y por el mismo camino
 * que el formulario (UsuarioService::crear), así una fila con errores no revierte
 * las demás. Idempotencia: la identificación identifica a la persona; si ya existe,
 * la fila se omite, así que volver a subir el mismo archivo no duplica usuarios.
 */
class CargaMasivaService
{
    public const CREADA = 'CREADA';

    public const OMITIDA = 'OMITIDA';

    public const ERROR = 'ERROR';

    /**
     * Columna del archivo → campo del alta. El usuario y el correo se generan, y la
     * contraseña la define cada usuario con su enlace de registro; si el archivo trae
     * las columnas "usuario" o "contrasena", se ignoran.
     */
    private const CAMPOS = [
        'identificacion' => 'identificacion',
        'nombres' => 'nombres',
        'apellidos' => 'apellidos',
        'fecha_nacimiento' => 'fecha_nacimiento',
    ];

    public function __construct(
        private readonly UsuarioService $usuarios,
        private readonly RecuperacionPasswordService $recuperacion,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * @return array{resumen: array<string, int>, filas: list<array<string, mixed>>}
     */
    public function procesar(UploadedFile $archivo): array
    {
        $lector = new LectorArchivo($archivo->getRealPath(), strtolower($archivo->getClientOriginalExtension()));
        $this->validarArchivo($lector);

        $filas = [];
        foreach ($lector->filas() as $numero => $fila) {
            $filas[] = ['fila' => $numero, ...$this->procesarFila($fila)];
        }

        $conteo = array_count_values(array_column($filas, 'estado'));
        $resumen = [
            'total' => count($filas),
            'creadas' => $conteo[self::CREADA] ?? 0,
            'omitidas' => $conteo[self::OMITIDA] ?? 0,
            'con_error' => $conteo[self::ERROR] ?? 0,
        ];

        $this->auditoria->registrar(AccionAuditoria::CargaMasivaProcesada, 'usuarios', null, [
            'archivo' => $archivo->getClientOriginalName(),
            'hash_archivo' => hash_file('sha256', $archivo->getRealPath()),
            ...$resumen,
        ]);

        return ['resumen' => $resumen, 'filas' => $filas];
    }

    /**
     * Problemas que impiden procesar el archivo completo: se rechaza antes de crear nada.
     */
    private function validarArchivo(LectorArchivo $lector): void
    {
        $faltantes = $lector->columnasFaltantes(config('carga_masiva.columnas'));
        if ($faltantes !== []) {
            throw new CargaMasivaRechazada('Al archivo le faltan columnas: '.implode(', ', $faltantes).'.');
        }

        $maximo = config('carga_masiva.max_filas');
        $cantidad = $lector->filas()->take($maximo + 1)->count();

        if ($cantidad === 0) {
            throw new CargaMasivaRechazada('El archivo no contiene filas para procesar.');
        }

        if ($cantidad > $maximo) {
            throw new CargaMasivaRechazada(sprintf(
                'El archivo supera el máximo de %s filas por carga. Divídalo en archivos más pequeños.',
                number_format($maximo, 0, ',', '.'),
            ));
        }
    }

    /**
     * @param  array<string, string>  $fila
     * @return array<string, mixed>
     */
    private function procesarFila(array $fila): array
    {
        $datos = [];
        foreach (self::CAMPOS as $columna => $campo) {
            $datos[$campo] = $fila[$columna] ?? '';
        }
        $datos['fecha_nacimiento'] = LectorArchivo::normalizarFecha($datos['fecha_nacimiento']);

        $resultado = ['identificacion' => $datos['identificacion'], 'usuario' => null];

        if ($this->yaRegistrada($datos['identificacion'])) {
            return [...$resultado, 'estado' => self::OMITIDA, 'mensaje' => 'La identificación ya está registrada; la fila se omitió.'];
        }

        $validador = Validator::make($datos, ReglasUsuario::creacion());
        if ($validador->fails()) {
            return [...$resultado, 'estado' => self::ERROR, 'mensaje' => 'La fila tiene datos no válidos.', 'errores' => $this->erroresPorColumna($validador->errors()->toArray())];
        }

        try {
            $usuario = $this->usuarios->crear($validador->validated(), 'carga_masiva');
        } catch (UniqueConstraintViolationException) {
            // Otra carga o un alta simultánea registró la misma identificación entre la
            // validación y el INSERT, o se agotaron los reintentos del usuario o el correo
            return $this->yaRegistrada($datos['identificacion'])
                ? [...$resultado, 'estado' => self::OMITIDA, 'mensaje' => 'La identificación ya está registrada; la fila se omitió.']
                : [...$resultado, 'estado' => self::ERROR, 'mensaje' => 'No se pudo crear el usuario. Vuelva a procesar el archivo.'];
        }

        return [
            ...$resultado,
            'usuario' => $usuario->user_name,
            'estado' => self::CREADA,
            'mensaje' => 'Usuario creado.',
            'correo' => $usuario->mail,
            'enlace_registro' => $this->recuperacion->enlaceDeRegistro($usuario),
        ];
    }

    private function yaRegistrada(string $identificacion): bool
    {
        return $identificacion !== '' && Persona::withTrashed()->where('identificacion', $identificacion)->exists();
    }

    /**
     * Los errores se informan con el nombre de la columna del archivo.
     */
    private function erroresPorColumna(array $errores): array
    {
        $columnas = array_flip(self::CAMPOS);
        $resultado = [];

        foreach ($errores as $campo => $mensajes) {
            $resultado[$columnas[$campo] ?? $campo] = $mensajes;
        }

        return $resultado;
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\Persona;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use Database\Seeders\OpcionMenuSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class CargaMasivaTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const ENCABEZADO = 'identificacion;nombres;apellidos;fecha_nacimiento';

    private Usuario $admin;

    private ?string $token = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolSeeder::class, OpcionMenuSeeder::class]);
        $this->admin = Usuario::factory()->administrador()->create();
    }

    public function test_solo_un_administrador_puede_cargar_usuarios(): void
    {
        $this->comoUsuario(Usuario::factory()->comun()->create())
            ->post('/api/v1/cargas-masivas', ['archivo' => $this->csv([])], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_crea_los_usuarios_de_un_csv_de_excel_en_espanol(): void
    {
        // Excel en español separa con punto y coma, agrega BOM y puede usar encabezados con tildes
        $contenido = "\u{FEFF}Identificación;Nombres;Apellidos;Fecha de nacimiento\n"
            ."1203574901;Juan Alberto;Piguave Loor;14/05/1990\n"
            ."0912345678;María José;Pincay Tomalá;1988-11-02\n";

        $respuesta = $this->cargar(UploadedFile::fake()->createWithContent('usuarios.csv', $contenido))
            ->assertOk()
            ->assertJsonPath('data.resumen', ['total' => 2, 'creadas' => 2, 'omitidas' => 0, 'con_error' => 0])
            ->assertJsonPath('data.filas.0.fila', 2)
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.0.usuario', 'JPiguave01')
            ->assertJsonPath('data.filas.0.correo', 'jpiguavel@mail.com')
            ->assertJsonPath('data.filas.1.usuario', 'MPincay01')
            ->assertJsonPath('data.filas.1.correo', 'mpincayt@mail.com');

        $usuario = Usuario::query()->where('user_name', 'JPiguave01')->sole();
        $this->assertSame('1990-05-14', $usuario->persona->fecha_nacimiento->format('Y-m-d'));
        $this->assertTrue($usuario->roles->pluck('rol_name')->contains('USUARIO'));

        // Cada fila creada trae su propio enlace de registro
        $enlaces = array_column($respuesta->json('data.filas'), 'enlace_registro');
        $this->assertCount(2, array_unique($enlaces));
        $this->assertStringContainsString('/completar-registro?token=', $enlaces[0]);
        $this->assertSame(2, TokenRecuperacion::query()->count());
    }

    public function test_reporta_los_errores_de_cada_fila_sin_afectar_a_las_demas(): void
    {
        $respuesta = $this->cargar($this->csv([
            '1203574901;Juan Alberto;Piguave Loor;1990-05-14',
            '0911112222;Ana;Zambrano Mora;31/02/1990',
            '1712345679;Luis;Cedeño Vera;1985-01-20',
        ]))->assertOk();

        $respuesta->assertJsonPath('data.resumen', ['total' => 3, 'creadas' => 2, 'omitidas' => 0, 'con_error' => 1])
            ->assertJsonPath('data.filas.1.fila', 3)
            ->assertJsonPath('data.filas.1.estado', 'ERROR')
            ->assertJsonPath('data.filas.1.errores.identificacion.0', 'La identificación no puede tener cuatro dígitos iguales consecutivos.')
            ->assertJsonPath('data.filas.2.estado', 'CREADA');

        $this->assertEqualsCanonicalizing(
            ['identificacion', 'fecha_nacimiento'],
            array_keys($respuesta->json('data.filas.1.errores')),
        );
        $this->assertFalse(Persona::query()->where('identificacion', '0911112222')->exists());
    }

    public function test_reprocesar_el_mismo_archivo_no_duplica_usuarios(): void
    {
        $filas = [
            '1203574901;Juan Alberto;Piguave Loor;1990-05-14',
            '0912345678;María José;Pincay Tomalá;1988-11-02',
        ];
        $this->cargar($this->csv($filas))->assertJsonPath('data.resumen.creadas', 2);

        $this->cargar($this->csv($filas))
            ->assertOk()
            ->assertJsonPath('data.resumen', ['total' => 2, 'creadas' => 0, 'omitidas' => 2, 'con_error' => 0])
            ->assertJsonPath('data.filas.0.estado', 'OMITIDA');

        $this->assertSame(3, Usuario::count());
    }

    public function test_una_identificacion_repetida_en_el_mismo_archivo_se_crea_una_sola_vez(): void
    {
        $this->cargar($this->csv([
            '1203574901;Juan Alberto;Piguave Loor;1990-05-14',
            '1203574901;Juan Alberto;Piguave Loor;1990-05-14',
        ]))
            ->assertOk()
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.1.estado', 'OMITIDA');
    }

    public function test_un_homonimo_recibe_el_usuario_con_el_siguiente_numero(): void
    {
        Usuario::factory()->comun()->create(['user_name' => 'JPiguave01']);

        $this->cargar($this->csv(['1203574901;Juan Alberto;Piguave Loor;1990-05-14']))
            ->assertOk()
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.0.usuario', 'JPiguave02');
    }

    public function test_ignora_las_columnas_usuario_y_contrasena_de_un_archivo_anterior(): void
    {
        $contenido = "identificacion;nombres;apellidos;fecha_nacimiento;usuario;contrasena\n"
            ."1203574901;Juan Alberto;Piguave Loor;1990-05-14;Elegido2026;Clave#2026\n";

        $this->cargar(UploadedFile::fake()->createWithContent('usuarios.csv', $contenido))
            ->assertOk()
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.0.usuario', 'JPiguave01');

        $this->assertFalse(Hash::check('Clave#2026', Usuario::query()->where('user_name', 'JPiguave01')->value('password')));
    }

    public function test_acepta_xlsx_con_fechas_e_identificaciones_numericas(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'carga').'.xlsx';
        SimpleExcelWriter::create($ruta)
            ->addRow(['identificacion' => 1203574901, 'nombres' => 'Juan Alberto', 'apellidos' => 'Piguave Loor', 'fecha_nacimiento' => new \DateTimeImmutable('1990-05-14')])
            ->close();

        $this->cargar(new UploadedFile($ruta, 'usuarios.xlsx', null, null, true))
            ->assertOk()
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.0.identificacion', '1203574901');

        $this->assertSame('1990-05-14', Persona::query()->where('identificacion', '1203574901')->sole()->fecha_nacimiento->format('Y-m-d'));
        unlink($ruta);
    }

    public function test_convierte_a_utf8_un_csv_guardado_en_windows_1252(): void
    {
        $contenido = mb_convert_encoding(self::ENCABEZADO."\n1712345679;José;Muñoz Cedeño;1985-01-20\n", 'Windows-1252', 'UTF-8');

        $this->cargar(UploadedFile::fake()->createWithContent('usuarios.csv', $contenido))
            ->assertOk()
            ->assertJsonPath('data.filas.0.estado', 'CREADA')
            ->assertJsonPath('data.filas.0.correo', 'jmunozc@mail.com');

        $this->assertSame('Muñoz Cedeño', Persona::query()->where('identificacion', '1712345679')->value('apellidos'));
    }

    public function test_rechaza_el_archivo_completo_si_faltan_columnas(): void
    {
        $contenido = "identificacion;nombres;apellidos\n1203574901;Juan;Piguave Loor\n";

        $this->cargar(UploadedFile::fake()->createWithContent('usuarios.csv', $contenido))
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'ARCHIVO_NO_VALIDO')
            ->assertJsonPath('mensaje', 'Al archivo le faltan columnas: fecha_nacimiento.');
    }

    public function test_rechaza_el_archivo_completo_si_supera_el_maximo_de_filas(): void
    {
        config(['carga_masiva.max_filas' => 2]);

        $this->cargar($this->csv([
            '1203574901;Juan Alberto;Piguave Loor;1990-05-14',
            '0912345678;María José;Pincay Tomalá;1988-11-02',
            '1712345679;Luis;Cedeño Vera;1985-01-20',
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'ARCHIVO_NO_VALIDO')
            ->assertJsonPath('mensaje', 'El archivo supera el máximo de 2 filas por carga. Divídalo en archivos más pequeños.');

        $this->assertSame(1, Usuario::count());
    }

    public function test_rechaza_un_archivo_sin_filas_o_de_otro_tipo(): void
    {
        $this->cargar($this->csv(['', ';;;']))
            ->assertUnprocessable()
            ->assertJsonPath('mensaje', 'El archivo no contiene filas para procesar.');

        $this->cargar(UploadedFile::fake()->createWithContent('usuarios.txt', self::ENCABEZADO))
            ->assertUnprocessable()
            ->assertJsonPath('errores.archivo.0', 'El archivo debe ser CSV o XLSX.');
    }

    public function test_audita_el_resumen_de_la_carga_sin_los_enlaces_de_registro(): void
    {
        $this->cargar($this->csv(['1203574901;Juan Alberto;Piguave Loor;1990-05-14']))->assertOk();

        $resumen = Auditoria::query()->where('accion', AccionAuditoria::CargaMasivaProcesada)->sole();
        $this->assertSame($this->admin->id_usuario, $resumen->id_usuario);
        $this->assertSame('usuarios.csv', $resumen->datos['archivo']);
        $this->assertSame(1, $resumen->datos['creadas']);

        $alta = Auditoria::query()->where('accion', AccionAuditoria::UsuarioCreado)->sole();
        $this->assertSame('carga_masiva', $alta->datos['origen']);
        $this->assertStringNotContainsString('completar-registro', Auditoria::query()->pluck('datos')->toJson());
    }

    /**
     * @param  list<string>  $filas
     */
    private function csv(array $filas): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('usuarios.csv', implode("\n", [self::ENCABEZADO, ...$filas])."\n");
    }

    private function cargar(UploadedFile $archivo): TestResponse
    {
        // Sesión única: se reutiliza el mismo token en todas las cargas de la prueba
        $this->token ??= $this->tokenDe($this->admin);

        return $this->withToken($this->token)
            ->post('/api/v1/cargas-masivas', ['archivo' => $archivo], ['Accept' => 'application/json']);
    }
}

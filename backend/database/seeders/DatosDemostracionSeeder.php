<?php

namespace Database\Seeders;

use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Enums\NombreRol;
use App\Enums\ResultadoIntento;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos de demostración: administradores, usuarios comunes (incluidos el ejemplo
 * del enunciado y un homónimo), una cuenta bloqueada y 14 días de historial de
 * sesiones e intentos para que Bienvenida y Dashboard muestren datos reales.
 *
 * Idempotente: una persona se identifica por su identificación y solo se crea si
 * no existe; el historial solo se genera para usuarios que aún no tienen sesiones.
 * Las altas pasan por UsuarioService, así que los correos los genera la misma
 * función de la base que usa la aplicación.
 */
class DatosDemostracionSeeder extends Seeder
{
    public const PASSWORD_ADMIN = 'Admin#2026';

    public const PASSWORD_SOPORTE = 'Soporte#2026';

    public const PASSWORD_USUARIOS = 'Usuario#2026';

    private const DIAS_DE_HISTORIAL = 14;

    /** identificación, nombres, apellidos, fecha de nacimiento, usuario */
    private const ADMINISTRADORES = [
        ['0950471390', 'Gabriela Fernanda', 'Mora Andrade', '1988-07-19', 'Admin2026', self::PASSWORD_ADMIN],
        ['1310248567', 'Luis Alberto', 'Cedeño Vera', '1985-02-11', 'Soporte2026', self::PASSWORD_SOPORTE],
    ];

    private const USUARIOS = [
        // Ejemplo del enunciado y un homónimo: jpiguavel@mail.com y jpiguavel1@mail.com
        ['1203574901', 'Juan Alberto', 'Piguave Loor', '1990-05-14', 'JPiguave01'],
        ['1309876541', 'Juan Andrés', 'Piguave Lucas', '1993-08-22', 'JPiguave02'],
        ['0931010511', 'Ana María', 'Zambrano Mora', '1995-03-09', 'AZambrano03'],
        ['0923456781', 'María José', 'Pincay Tomalá', '1988-11-02', 'MPincay04'],
        ['1712345679', 'Carlos Andrés', 'Vera Mendoza', '1985-01-20', 'CVera05'],
        ['1308765432', 'Rosa Elena', 'Macías de la Torre', '1991-04-12', 'RMacias06'],
        ['0802345671', 'Pedro Pablo', 'Quiñónez Bravo', '1987-09-30', 'PQuinonez07'],
        ['1314567892', 'Lucía Fernanda', 'Intriago Solórzano', '1996-06-18', 'LIntriago08'],
        ['1306543218', 'Jorge Luis', 'Alcívar Chávez', '1983-12-05', 'JAlcivar09'],
        ['1309182736', 'Diana Carolina', 'Moreira Delgado', '1994-02-27', 'DMoreira10'],
        ['0912873465', 'Andrés Felipe', 'Ponce Valencia', '1989-10-08', 'APonce11'],
        ['1305647382', 'Verónica Patricia', 'Bermúdez Cevallos', '1982-07-23', 'VBermudez12'],
        ['1312093847', 'Miguel Ángel', 'Santana Barcia', '1997-01-15', 'MSantana13'],
        ['1719283746', 'Paola Andrea', 'Muñoz Cedeño', '1992-09-04', 'PMunoz14'],
        ['1307465829', 'Ricardo Xavier', 'Loor Zambrano', '1986-05-29', 'RLoor15'],
        ['1310928374', 'Karla Estefanía', 'Mero Anchundia', '1998-11-11', 'KMero16'],
        ['0915243687', 'Fernando José', 'García Palma', '1981-03-17', 'FGarcia17'],
        ['1302837465', 'Gloria Esperanza', 'Cantos Reyes', '1979-08-01', 'GCantos18'],
        ['1720394857', 'Daniel Sebastián', 'Villacís Ortiz', '1999-04-24', 'DVillacis19'],
        ['1304958372', 'Mónica Alexandra', 'Vélez Arteaga', '1990-12-19', 'MVelez20'],
        ['1311029384', 'Héctor Iván', 'San Andrés Pico', '1984-06-07', 'HSanAndres21'],
        ['1309283746', 'Silvia Lorena', 'Tóala Plúas', '1993-10-13', 'SToala22'],
        ['1306574839', 'Esteban Mauricio', 'Párraga Mieles', '1987-02-02', 'EParraga23'],
        ['0927364518', 'Natalia Belén', 'Espinoza Guerrero', '1995-07-30', 'NEspinoza24'],
        // Sin segundo apellido: el correo no lleva inicial final
        ['1303948576', 'Óscar Rodrigo', 'Sornoza', '1980-09-21', 'OSornoza25'],
        ['1312876543', 'Valeria Sofía', 'de la Cruz Ibarra', '1996-03-03', 'VdelaCruz26'],
    ];

    private const IDENTIFICACION_BLOQUEADA = '0931010511';

    public function __construct(private readonly UsuarioService $usuarios) {}

    public function run(): void
    {
        // Datos reproducibles: la misma semilla produce el mismo historial
        mt_srand(2026);

        foreach (self::ADMINISTRADORES as $datos) {
            $this->asegurarUsuario($datos, NombreRol::Administrador);
        }

        foreach (self::USUARIOS as $datos) {
            $this->asegurarUsuario([...$datos, self::PASSWORD_USUARIOS], NombreRol::Usuario);
        }

        $this->bloquearCuentaDeEjemplo();

        Usuario::query()
            ->with('persona')
            ->whereDoesntHave('sesiones')
            ->orderBy('id_usuario')
            ->get()
            ->each(fn (Usuario $usuario) => $this->generarHistorial($usuario));

        $this->intentosConUsuarioInexistente();
    }

    private function asegurarUsuario(array $datos, NombreRol $rol): void
    {
        [$identificacion, $nombres, $apellidos, $fechaNacimiento, $userName, $password] = $datos;

        if (Persona::withTrashed()->where('identificacion', $identificacion)->exists()) {
            return;
        }

        $usuario = $this->usuarios->crear([
            'identificacion' => $identificacion,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'fecha_nacimiento' => $fechaNacimiento,
            'user_name' => $userName,
            'password' => $password,
        ], 'datos_demostracion');

        if ($rol === NombreRol::Administrador) {
            $usuario->roles()->sync([Rol::query()->where('rol_name', $rol->value)->value('id_rol')]);
        }
    }

    private function bloquearCuentaDeEjemplo(): void
    {
        $usuario = Usuario::query()
            ->whereHas('persona', fn ($persona) => $persona->where('identificacion', self::IDENTIFICACION_BLOQUEADA))
            ->first();

        if ($usuario === null || $usuario->status === EstadoUsuario::Bloqueado) {
            return;
        }

        $ayer = CarbonImmutable::now()->subDay()->setTime(21, 0);
        foreach (range(0, 2) as $minuto) {
            $this->registrarIntento($usuario->id_usuario, ResultadoIntento::CredencialesInvalidas, $ayer->addMinutes($minuto), '186.46.120.17');
        }

        $usuario->forceFill(['status' => EstadoUsuario::Bloqueado, 'intentos_fallidos' => 3])->save();
    }

    /**
     * Una sesión como máximo por día, entre las 07:00 y las 19:00 hora local, que
     * termina antes de la siguiente: así se respeta la restricción EXCLUDE de sessions.
     */
    private function generarHistorial(Usuario $usuario): void
    {
        $zona = config('app.zona_horaria_local');
        $ahora = CarbonImmutable::now();
        $ip = sprintf('186.46.%d.%d', mt_rand(1, 254), mt_rand(1, 254));
        $sesiones = [];

        for ($dia = self::DIAS_DE_HISTORIAL - 1; $dia >= 0; $dia--) {
            if (mt_rand(1, 100) > 60) {
                continue;
            }

            $ingreso = $ahora->setTimezone($zona)->subDays($dia)->setTime(mt_rand(7, 18), mt_rand(0, 59))->utc();
            $cierre = $ingreso->addMinutes(mt_rand(5, 90));

            if ($cierre->greaterThanOrEqualTo($ahora)) {
                continue;
            }

            // De vez en cuando, una contraseña mal escrita antes de ingresar
            if (mt_rand(1, 100) <= 20) {
                $this->registrarIntento($usuario->id_usuario, ResultadoIntento::CredencialesInvalidas, $ingreso->subMinutes(2), $ip);
            }
            $this->registrarIntento($usuario->id_usuario, ResultadoIntento::Exitoso, $ingreso, $ip);

            $sesiones[] = [
                'id_usuario' => $usuario->id_usuario,
                'fecha_ingreso' => $ingreso,
                'fecha_cierre' => $cierre,
                'token_hash' => hash('sha256', Str::random(64)),
                'motivo_cierre' => (mt_rand(1, 100) <= 75 ? MotivoCierreSesion::Logout : MotivoCierreSesion::Expirada)->value,
                'ip' => $ip,
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0',
            ];
        }

        DB::table('sessions')->insert($sesiones);
    }

    /**
     * Intentos con un identificador que no corresponde a ninguna cuenta: se
     * registran sin usuario.
     */
    private function intentosConUsuarioInexistente(): void
    {
        if (DB::table('intentos_login')->whereNull('id_usuario')->exists()) {
            return;
        }

        $ahora = CarbonImmutable::now();
        foreach (range(1, 6) as $i) {
            $this->registrarIntento(null, ResultadoIntento::CredencialesInvalidas, $ahora->subDays($i * 2)->subMinutes($i * 7), '45.188.33.'.(10 + $i));
        }
    }

    private function registrarIntento(?int $idUsuario, ResultadoIntento $resultado, CarbonImmutable $fecha, string $ip): void
    {
        DB::table('intentos_login')->insert([
            'id_usuario' => $idUsuario,
            'resultado' => $resultado->value,
            'fecha' => $fecha,
            'ip' => $ip,
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/142.0',
        ]);
    }
}

<?php

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Enums\NombreRol;
use App\Exceptions\OperacionNoAplicable;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persona y usuario forman un agregado: se crean, editan y eliminan juntos,
 * siempre dentro de una transacción que incluye su auditoría.
 */
class UsuarioService
{
    private const CAMPOS_PERSONA = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento'];

    private const COLUMNAS_ORDENABLES = [
        'nombres' => 'persona.nombres',
        'apellidos' => 'persona.apellidos',
        'identificacion' => 'persona.identificacion',
        'user_name' => 'usuarios.user_name',
        'mail' => 'usuarios.mail',
        'status' => 'usuarios.status',
        'created_at' => 'usuarios.created_at',
    ];

    public function __construct(
        private readonly GeneradorCorreo $correos,
        private readonly GeneradorUsuario $nombresDeUsuario,
        private readonly SesionService $sesiones,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * @param  array{buscar?: ?string, estado?: ?string, rol?: ?string, orden?: ?string, direccion?: ?string, por_pagina?: ?int}  $filtros
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $query = Usuario::query()
            ->select('usuarios.*')
            ->join('persona', 'persona.id_persona', '=', 'usuarios.id_persona')
            ->with(['persona', 'roles'])
            ->withExists(['sesiones as sesion_activa' => fn ($sesiones) => $sesiones->vigentes(now())]);

        if (filled($filtros['buscar'] ?? null)) {
            // Se escapan los comodines de LIKE: el texto se busca literalmente
            $termino = '%'.addcslashes(mb_strtolower(trim($filtros['buscar'])), '%_\\').'%';

            $query->where(fn ($q) => $q
                ->whereRaw('lower(persona.nombres) LIKE ?', [$termino])
                ->orWhereRaw('lower(persona.apellidos) LIKE ?', [$termino])
                ->orWhereRaw('lower(usuarios.user_name) LIKE ?', [$termino])
                ->orWhere('usuarios.mail', 'LIKE', $termino)
                ->orWhere('persona.identificacion', 'LIKE', $termino));
        }

        if (filled($filtros['estado'] ?? null)) {
            $query->where('usuarios.status', $filtros['estado']);
        }

        if (filled($filtros['rol'] ?? null)) {
            $query->whereHas('roles', fn ($roles) => $roles->where('rol_name', $filtros['rol']));
        }

        $columna = self::COLUMNAS_ORDENABLES[$filtros['orden'] ?? 'apellidos'] ?? self::COLUMNAS_ORDENABLES['apellidos'];
        $direccion = ($filtros['direccion'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($columna, $direccion)
            ->orderBy('usuarios.id_usuario')
            ->paginate(min((int) ($filtros['por_pagina'] ?? 10), 100))
            ->withQueryString();
    }

    /**
     * El nombre de usuario y el correo se generan a partir de los nombres y apellidos.
     * La contraseña la define el usuario con el enlace de registro; mientras tanto la
     * cuenta queda PENDIENTE y con una contraseña aleatoria que nadie conoce. Solo los datos de
     * demostración fijan user_name y password, para mantener las credenciales
     * documentadas; la API y la carga masiva nunca los envían.
     *
     * @param  array{nombres: string, apellidos: string, identificacion: string, fecha_nacimiento: string, user_name?: string, password?: string}  $datos
     */
    public function crear(array $datos, ?string $origen = null): Usuario
    {
        return $this->conReintentoPorCorreo(fn () => DB::transaction(function () use ($datos, $origen) {
            $persona = Persona::create(array_intersect_key($datos, array_flip(self::CAMPOS_PERSONA)));

            // El usuario y el correo se generan dentro de la transacción: sus bloqueos
            // se mantienen hasta que el INSERT queda confirmado.
            $usuario = Usuario::create([
                'id_persona' => $persona->id_persona,
                'user_name' => $datos['user_name'] ?? $this->nombresDeUsuario->generar($datos['nombres'], $datos['apellidos']),
                'password' => $datos['password'] ?? Str::random(64),
                'status' => isset($datos['password']) ? EstadoUsuario::Activo : EstadoUsuario::Pendiente,
                'mail' => $this->correos->generar($datos['nombres'], $datos['apellidos']),
            ]);

            $usuario->roles()->attach(
                Rol::query()->where('rol_name', NombreRol::Usuario->value)->firstOrFail()
            );

            $usuario->load(['persona', 'roles']);

            $this->auditoria->registrar(AccionAuditoria::UsuarioCreado, 'usuarios', $usuario->id_usuario, array_filter([
                'despues' => $this->foto($usuario),
                'origen' => $origen,
            ]));

            return $usuario;
        }));
    }

    /**
     * @param  array<string, mixed>  $datos  solo los campos que el actor puede modificar
     */
    public function actualizar(Usuario $usuario, array $datos, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($usuario, $datos, $actor) {
            $usuario->load(['persona', 'roles']);
            $antes = $this->foto($usuario);

            $usuario->persona->fill(array_intersect_key($datos, array_flip(self::CAMPOS_PERSONA)))->save();
            $usuario->fill(array_intersect_key($datos, array_flip(['user_name', 'password'])))->save();

            $cambioPassword = array_key_exists('password', $datos);
            $propia = $actor->is($usuario);
            $despues = $this->foto($usuario->refresh()->load(['persona', 'roles']));
            $campos = array_keys(array_diff_assoc($despues, $antes));

            if ($cambioPassword && $propia) {
                // El usuario cambió su propia contraseña: conserva su sesión actual
                $this->auditoria->registrar(AccionAuditoria::ContrasenaCambiada, 'usuarios', $usuario->id_usuario, [
                    'campos' => ['password'],
                    'origen' => 'datos_propios',
                ], $actor);
            }

            if ($cambioPassword && ! $propia) {
                $campos[] = 'password';

                // Si el administrador cambia la contraseña de otro usuario, quien tuviera
                // su sesión abierta pierde el acceso
                $vigente = $this->sesiones->vigente($usuario, now());
                if ($vigente !== null) {
                    $this->sesiones->cerrar($vigente, MotivoCierreSesion::Revocada, now());
                }
            }

            if ($campos !== []) {
                $this->auditoria->registrar(AccionAuditoria::UsuarioActualizado, 'usuarios', $usuario->id_usuario, [
                    'antes' => array_intersect_key($antes, array_flip($campos)),
                    'despues' => array_intersect_key($despues, array_flip($campos)),
                    'campos' => $campos,
                ], $actor);
            }

            return $usuario;
        });
    }

    /**
     * Eliminación lógica de la persona y su cuenta; la sesión abierta se revoca.
     */
    public function eliminar(Usuario $usuario, Usuario $actor): void
    {
        DB::transaction(function () use ($usuario, $actor) {
            $vigente = $this->sesiones->vigente($usuario, now());
            if ($vigente !== null) {
                $this->sesiones->cerrar($vigente, MotivoCierreSesion::Revocada, now());
            }

            $usuario->load(['persona', 'roles']);
            $foto = $this->foto($usuario);

            $usuario->delete();
            $usuario->persona->delete();

            $this->auditoria->registrar(AccionAuditoria::UsuarioEliminado, 'usuarios', $usuario->id_usuario, [
                'antes' => $foto,
            ], $actor);
        });
    }

    /**
     * Cierra la sesión abierta de un usuario por decisión de un administrador.
     */
    public function revocarSesion(Usuario $usuario, Usuario $actor): void
    {
        DB::transaction(function () use ($usuario, $actor) {
            $ahora = now();
            $vigente = $this->sesiones->vigente($usuario, $ahora);

            if ($vigente === null) {
                throw new OperacionNoAplicable('El usuario no tiene una sesión activa.');
            }

            $this->sesiones->cerrar($vigente, MotivoCierreSesion::Revocada, $ahora);

            $this->auditoria->registrar(AccionAuditoria::SesionRevocada, 'usuarios', $usuario->id_usuario, [
                'id_session' => $vigente->id_session,
                'motivo' => 'administrador',
            ], $actor);
        });
    }

    /**
     * Datos auditables del agregado (nunca la contraseña).
     */
    private function foto(Usuario $usuario): array
    {
        return [
            'nombres' => $usuario->persona->nombres,
            'apellidos' => $usuario->persona->apellidos,
            'identificacion' => $usuario->persona->identificacion,
            'fecha_nacimiento' => $usuario->persona->fecha_nacimiento?->format('Y-m-d'),
            'user_name' => $usuario->user_name,
            'mail' => $usuario->mail,
            'status' => $usuario->status->value,
        ];
    }

    /**
     * Los UNIQUE de mail y de user_name son la última defensa de la generación de
     * correos y usuarios. Si saltan (por ejemplo, por un valor insertado por fuera de
     * la aplicación), la creación se reintenta y se asigna el siguiente número libre.
     */
    private function conReintentoPorCorreo(callable $operacion, int $intentos = 3): Usuario
    {
        for ($intento = 1; ; $intento++) {
            try {
                return $operacion();
            } catch (UniqueConstraintViolationException $e) {
                if (! in_array($e->index, ['usuarios_mail_unique', 'usuarios_user_name_unique'], true) || $intento >= $intentos) {
                    throw $e;
                }
            }
        }
    }
}

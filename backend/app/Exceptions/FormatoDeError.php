<?php

namespace App\Exceptions;

use App\Http\Middleware\AsignarIdSolicitud;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Convierte cualquier excepción de la API en una respuesta con la misma forma:
 * {mensaje, codigo, errores?, datos?, referencia}.
 */
class FormatoDeError
{
    /**
     * Atributo de la solicitud donde el guard deja el motivo concreto de un 401
     * (sesión expirada, revocada, reemplazada).
     */
    public const ATRIBUTO_AUTENTICACION = 'error_autenticacion';

    /**
     * Restricciones UNIQUE de la base traducidas al campo del formulario. Cubren la
     * carrera entre la validación y el INSERT: si dos solicitudes pasan la validación
     * a la vez, la base rechaza la segunda y aquí se responde como un 422 normal.
     */
    private const RESTRICCIONES_UNICAS = [
        'usuarios_user_name_unique' => ['user_name', 'El usuario ya está registrado.'],
        'usuarios_mail_unique' => ['mail', 'El correo ya está registrado.'],
        'persona_identificacion_unique' => ['identificacion', 'La identificación ya está registrada.'],
        'usuarios_id_persona_unique' => ['identificacion', 'La persona ya tiene una cuenta.'],
    ];

    public static function respuesta(Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        [$status, $codigo, $mensaje, $errores, $datos] = self::clasificar($e, $request);

        $cuerpo = ['mensaje' => $mensaje, 'codigo' => $codigo];

        if ($errores !== null) {
            $cuerpo['errores'] = $errores;
        }

        if ($datos !== null) {
            $cuerpo['datos'] = $datos;
        }

        $cuerpo['referencia'] = $request->attributes->get(AsignarIdSolicitud::ATRIBUTO);

        $cabeceras = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return new JsonResponse($cuerpo, $status, $cabeceras);
    }

    /**
     * @return array{int, string, string, array<string, array<int, string>>|null, array<string, mixed>|null}
     */
    private static function clasificar(Throwable $e, Request $request): array
    {
        return match (true) {
            $e instanceof ExcepcionDeNegocio => [$e->status(), $e->codigo(), $e->getMessage(), null, $e->datos()],

            $e instanceof ValidationException => [422, 'VALIDACION', 'Los datos enviados no son válidos.', $e->errors(), null],

            $e instanceof UniqueConstraintViolationException => self::unicidad($e),

            $e instanceof AuthenticationException => self::autenticacion($request),

            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => [403, 'NO_AUTORIZADO', 'No tiene permiso para realizar esta acción.', null, null],

            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => [404, 'NO_ENCONTRADO', 'El recurso solicitado no existe.', null, null],

            $e instanceof MethodNotAllowedHttpException => [405, 'METODO_NO_PERMITIDO', 'El método no está permitido para este recurso.', null, null],

            $e instanceof ThrottleRequestsException,
            $e instanceof TooManyRequestsHttpException => [429, 'DEMASIADAS_SOLICITUDES', 'Demasiadas solicitudes. Espere un momento e intente nuevamente.', null, null],

            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), 'ERROR_HTTP', $e->getMessage() ?: 'La solicitud no se pudo procesar.', null, null],

            // Nunca se exponen detalles internos: el detalle queda en el log con la referencia
            default => [500, 'ERROR_INTERNO', 'Ocurrió un error inesperado. Si el problema persiste, comuníquese con soporte e indique la referencia.', null, null],
        };
    }

    private static function unicidad(UniqueConstraintViolationException $e): array
    {
        if (isset(self::RESTRICCIONES_UNICAS[$e->index])) {
            [$campo, $mensaje] = self::RESTRICCIONES_UNICAS[$e->index];

            return [422, 'VALIDACION', 'Los datos enviados no son válidos.', [$campo => [$mensaje]], null];
        }

        return [409, 'CONFLICTO', 'El registro ya existe.', null, null];
    }

    private static function autenticacion(Request $request): array
    {
        $detalle = $request->attributes->get(self::ATRIBUTO_AUTENTICACION);

        if (is_array($detalle)) {
            return [401, $detalle['codigo'], $detalle['mensaje'], null, null];
        }

        return [401, 'NO_AUTENTICADO', 'Debe iniciar sesión para continuar.', null, null];
    }
}

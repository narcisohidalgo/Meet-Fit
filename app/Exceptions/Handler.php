<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /** @var list<string> */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'new_password',
        'new_password_confirmation',
        'token',
    ];

    // Laravel ya ha separado aquí las redirecciones de autenticación y las respuestas JSON.
    protected function prepareResponse($request, Throwable $e)
    {
        $estado = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        $cabeceras = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];
        $mensajes = __('errores');
        [$titulo, $mensaje] = $mensajes[$estado] ?? $mensajes['general'];

        return response()->view('errors.estado', compact('estado', 'titulo', 'mensaje'), $estado, $cabeceras);
    }

    public function register(): void
    {
        $esApiV1 = fn (Request $request): bool => $request->is('api/v1', 'api/v1/*');
        $this->shouldRenderJsonWhen(fn (Request $request): bool => $esApiV1($request) || $request->expectsJson());

        $this->renderable(function (Throwable $error, Request $request) use ($esApiV1): ?JsonResponse {
            if (! $esApiV1($request) || $error instanceof ValidationException) {
                return null;
            }

            $estado = match (true) {
                $error instanceof AuthenticationException => 401,
                $error instanceof HttpExceptionInterface => $error->getStatusCode(),
                default => 500,
            };
            $cabeceras = $error instanceof HttpExceptionInterface ? $error->getHeaders() : [];
            if ($estado === 401) {
                $cabeceras['WWW-Authenticate'] = 'Bearer';
            }

            $mensaje = match ($estado) {
                401 => 'Se requiere un token válido.',
                403 => 'El token no tiene permiso para esta operación.',
                404 => 'Recurso no encontrado.',
                405 => 'Método no permitido.',
                429 => 'Demasiadas solicitudes.',
                default => $estado >= 500 ? 'Se produjo un error interno.' : 'No se pudo procesar la solicitud.',
            };

            return response()->json(['message' => $mensaje], $estado, $cabeceras);
        });
    }
}

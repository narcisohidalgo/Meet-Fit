<?php

namespace App\Actions;

use App\Enums\EstadoInscripcion;
use App\Mail\UnirseActividad;
use App\Models\Demandada;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

final class GestionarInscripciones
{
    public function inscribir(Demandada $actividad, User $usuario): EstadoInscripcion
    {
        return DB::transaction(function () use ($actividad, $usuario): EstadoInscripcion {
            $actual = $this->bloquear($actividad);
            $plazas = $this->promover($actual);
            $inscripcion = $actual->participantes()->where('id_users', $usuario->id)->lockForUpdate()->first();

            if ($inscripcion !== null) {
                return $inscripcion->estado;
            }

            $estado = $plazas > 0 ? EstadoInscripcion::Confirmada : EstadoInscripcion::EnEspera;
            $actual->participantes()->create(['id_users' => $usuario->id, 'estado' => $estado]);

            if ($estado === EstadoInscripcion::Confirmada) {
                $this->enviarConfirmacion($actual, $usuario);
            }

            return $estado;
        }, 3);
    }

    public function retirar(Demandada $actividad, User $actor, int $usuarioId): void
    {
        DB::transaction(function () use ($actividad, $actor, $usuarioId): void {
            $actual = $this->bloquear($actividad);
            abort_unless((int) $actor->id === $usuarioId || (int) $actual->id_users === (int) $actor->id, 404);

            $actual->participantes()->where('id_users', $usuarioId)->delete();
            $this->promover($actual);
        }, 3);
    }

    public function actualizarActividad(Demandada $actividad, array $datos): void
    {
        DB::transaction(function () use ($actividad, $datos): void {
            $actual = $this->bloquear($actividad);

            if (isset($datos['aforo']) && (int) $datos['aforo'] < $this->ocupadas($actual)) {
                throw ValidationException::withMessages([
                    'aforo' => 'El aforo no puede ser menor que el número de plazas confirmadas.',
                ]);
            }

            $actual->update($datos);
            $this->promover($actual);
        }, 3);
    }

    private function bloquear(Demandada $actividad): Demandada
    {
        // Todas las escrituras de aforo e inscripciones adquieren primero el mismo bloqueo de fila.
        return Demandada::query()->lockForUpdate()->findOrFail($actividad->getKey());
    }

    private function ocupadas(Demandada $actividad): int
    {
        return $actividad->confirmados()->lockForUpdate()->count();
    }

    private function promover(Demandada $actividad): int
    {
        if ($actividad->aforo === null) {
            return PHP_INT_MAX;
        }

        $plazas = $actividad->aforo - $this->ocupadas($actividad);
        if ($plazas <= 0) {
            return 0;
        }

        $pendientes = $actividad->enEspera()->with('usuarios')->orderBy('id')->limit($plazas)->lockForUpdate()->get();
        foreach ($pendientes as $inscripcion) {
            $inscripcion->update(['estado' => EstadoInscripcion::Confirmada]);

            if ($inscripcion->usuarios !== null) {
                $this->enviarConfirmacion($actividad, $inscripcion->usuarios);
            }
        }

        return $plazas - $pendientes->count();
    }

    private function enviarConfirmacion(Demandada $actividad, User $usuario): void
    {
        DB::afterCommit(function () use ($actividad, $usuario): void {
            try {
                Mail::to($usuario->email)->send(new UnirseActividad($usuario, $actividad->actividad->nombre));
            } catch (Throwable $error) {
                report($error);
            }
        });
    }
}

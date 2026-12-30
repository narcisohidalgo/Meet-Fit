<?php

namespace App\Actions;

use App\Enums\AvisoInscripcion;
use App\Enums\EstadoInscripcion;
use App\Models\Demandada;
use App\Models\ModeracionActividad;
use App\Models\User;
use App\Notifications\EstadoInscripcionNotification;
use App\Support\FechaActividad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

final class GestionarInscripciones
{
    public function inscribir(Demandada $actividad, User $usuario): EstadoInscripcion
    {
        return DB::transaction(function () use ($actividad, $usuario): EstadoInscripcion {
            $actual = $this->bloquear($actividad);
            abort_if($actual->oculta, 404);
            $plazas = $this->promover($actual);
            $inscripcion = $actual->participantes()->where('id_users', $usuario->id)->lockForUpdate()->first();

            if ($inscripcion !== null) {
                return $inscripcion->estado;
            }

            $estado = $plazas > 0 ? EstadoInscripcion::Confirmada : EstadoInscripcion::EnEspera;
            $actual->participantes()->create(['id_users' => $usuario->id, 'estado' => $estado]);

            $aviso = $estado === EstadoInscripcion::Confirmada ? AvisoInscripcion::Confirmada : AvisoInscripcion::EnEspera;
            $this->notificar($actual, $usuario, $aviso);

            return $estado;
        }, 3);
    }

    public function retirar(Demandada $actividad, User $actor, int $usuarioId): void
    {
        DB::transaction(function () use ($actividad, $actor, $usuarioId): void {
            $actual = $this->bloquear($actividad);
            abort_unless((int) $actor->id === $usuarioId || (int) $actual->id_users === (int) $actor->id, 404);

            $bajas = $actual->participantes()->where('id_users', $usuarioId)->delete();
            if ($bajas > 0 && (int) $actor->id !== $usuarioId) {
                $usuario = User::find($usuarioId);
                if ($usuario !== null) {
                    $this->notificar($actual, $usuario, AvisoInscripcion::Retirada);
                }
            }
            $this->promover($actual);
        }, 3);
    }

    public function actualizarActividad(Demandada $actividad, array $datos, bool $conservarSegundos = false): void
    {
        DB::transaction(function () use ($actividad, $datos, $conservarSegundos): void {
            $actual = $this->bloquear($actividad);

            if (isset($datos['aforo']) && (int) $datos['aforo'] < $this->ocupadas($actual)) {
                throw ValidationException::withMessages([
                    'aforo' => 'El aforo no puede ser menor que el número de plazas confirmadas.',
                ]);
            }

            // El formulario web solo muestra minutos. La API puede reemplazar la hora completa.
            if ($conservarSegundos && $datos['hora'] === FechaActividad::horaMinutos($actual->hora)) {
                unset($datos['hora']);
            }

            $actual->update($datos);
            $this->promover($actual);
        }, 3);
    }

    public function cancelarActividad(User $organizador, string $id): void
    {
        DB::transaction(function () use ($organizador, $id): void {
            $actividad = $organizador->demandadas()->lockForUpdate()->findOrFail($id);

            // La eliminación en cascada borra las dos listas. Cada cuenta recibe un único aviso.
            $destinatarios = User::query()
                ->whereIn('id', $actividad->participantes()->select('id_users'))
                ->get(['id', 'name', 'email']);

            if ($destinatarios->isNotEmpty()) {
                $actividad->load('actividad', 'lugar');
            }

            abort_unless($actividad->delete(), 500);

            foreach ($destinatarios as $usuario) {
                $this->notificar($actividad, $usuario, AvisoInscripcion::Cancelada);
            }
        }, 3);
    }

    public function moderarActividad(Demandada $actividad, User $administrador, bool $oculta, string $motivo): bool
    {
        return DB::transaction(function () use ($actividad, $administrador, $oculta, $motivo): bool {
            $actor = User::query()->lockForUpdate()->findOrFail($administrador->getKey());
            Gate::forUser($actor)->authorize('administrar');

            $actual = $this->bloquear($actividad);
            if ($actual->oculta === $oculta) {
                return false;
            }

            $actual->oculta = $oculta;
            $actual->save();
            ModeracionActividad::create([
                'administrador_id' => $actor->id,
                'actividad_id' => $actual->id,
                'oculta' => $oculta,
                'motivo' => $motivo,
            ]);

            if (! $oculta) {
                $this->promover($actual);
            }

            return true;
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
        if ($actividad->oculta) {
            return 0;
        }

        $plazas = $actividad->aforo === null ? PHP_INT_MAX : $actividad->aforo - $this->ocupadas($actividad);
        if ($plazas <= 0) {
            return 0;
        }

        $pendientes = $actividad->enEspera()->with('usuarios')->orderBy('id')->limit($plazas)->lockForUpdate()->get();
        foreach ($pendientes as $inscripcion) {
            $inscripcion->update(['estado' => EstadoInscripcion::Confirmada]);

            if ($inscripcion->usuarios !== null) {
                $this->notificar($actividad, $inscripcion->usuarios, AvisoInscripcion::Promovida);
            }
        }

        return $plazas - $pendientes->count();
    }

    private function notificar(Demandada $actividad, User $usuario, AvisoInscripcion $aviso): void
    {
        DB::afterCommit(function () use ($actividad, $usuario, $aviso): void {
            try {
                $usuario->notify(new EstadoInscripcionNotification(
                    $aviso,
                    $actividad->actividad->nombre,
                    FechaActividad::horario($actividad->dia, $actividad->hora),
                    $actividad->lugar->nombre,
                ));
            } catch (Throwable $error) {
                Log::warning('No se pudo enviar un aviso de inscripción.', [
                    'aviso' => $aviso->name,
                    'actividad_id' => $actividad->id,
                    'error' => $error::class,
                ]);
            }
        });
    }
}

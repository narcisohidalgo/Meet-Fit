<?php

namespace App\Queries;

use App\Models\Demandada;
use App\Models\User;
use App\Support\FechaActividad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ActividadesDisponibles
{
    /** @return Collection<int, Demandada> */
    public function obtener(?User $usuario, ?string $dia, int $actividad, ?string $provincia): Collection
    {
        $consulta = Demandada::with(['actividad', 'lugar.municipio.provincia']);

        if ($usuario !== null) {
            $consulta->withExists([
                'participantes as unido' => fn (Builder $inscripciones) => $inscripciones->where('id_users', $usuario->id),
            ]);
        }

        $fecha = FechaActividad::normalizar($dia);

        if ($fecha !== null) {
            $consulta->where('fecha', $fecha);
        }

        if ($actividad !== 0) {
            $consulta->where('id_actividad', $actividad);
        }

        if ($provincia !== null && $provincia !== '') {
            $consulta->whereHas('lugar.municipio.provincia', fn (Builder $lugares) => $lugares->where('nombre', $provincia)
            );
        }

        return $consulta->orderBy('id')->get();
    }
}

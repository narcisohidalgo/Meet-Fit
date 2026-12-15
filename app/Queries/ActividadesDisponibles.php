<?php

namespace App\Queries;

use App\Enums\EstadoInscripcion;
use App\Models\Demandada;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;

final class ActividadesDisponibles
{
    /** @return Paginator<int, Demandada> */
    public function obtener(?User $usuario, array $filtros): Paginator
    {
        $consulta = Demandada::with(['actividad', 'lugar.municipio.provincia'])->where('oculta', false)->withCount('confirmados');

        if ($usuario !== null) {
            $consulta->withExists([
                'confirmados as unido' => fn (Builder $inscripciones) => $inscripciones->where('id_users', $usuario->id),
                'enEspera as en_espera' => fn (Builder $inscripciones) => $inscripciones->where('id_users', $usuario->id),
            ]);
        }

        foreach (['dia' => '=', 'desde' => '>=', 'hasta' => '<='] as $campo => $operador) {
            if (isset($filtros[$campo])) {
                $consulta->where('fecha', $operador, $filtros[$campo]);
            }
        }

        if (isset($filtros['actividad_nombre'])) {
            $consulta->where('id_actividad', $filtros['actividad_nombre']);
        }

        if (isset($filtros['provincia_nombre'])) {
            $consulta->whereHas('lugar.municipio.provincia', fn (Builder $provincias) => $provincias->where('nombre', $filtros['provincia_nombre']));
        }

        if (isset($filtros['q'])) {
            $patron = '%'.strtr($filtros['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $nombreContiene = fn (Builder $nombres) => $nombres->whereRaw("nombre LIKE ? ESCAPE '!'", [$patron]);

            $consulta->where(fn (Builder $publicas) => $publicas
                ->whereHas('actividad', $nombreContiene)
                ->orWhereHas('lugar', $nombreContiene)
                ->orWhereHas('lugar.municipio', $nombreContiene)
                ->orWhereHas('lugar.municipio.provincia', $nombreContiene));
        }

        if (isset($filtros['con_plazas'])) {
            $confirmados = Participante::query()
                ->selectRaw('count(*)')
                ->whereColumn('id_actdemandada', 'actdemandada.id')
                ->where('estado', EstadoInscripcion::Confirmada);

            $consulta->where(fn (Builder $disponibles) => $disponibles
                ->whereNull('aforo')
                ->orWhere('aforo', '>', $confirmados));
        }

        return $consulta->orderBy('id')->simplePaginate(20);
    }
}

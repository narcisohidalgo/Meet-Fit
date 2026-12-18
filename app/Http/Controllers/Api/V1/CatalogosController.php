<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LugarResource;
use App\Models\Actividad;
use App\Models\Lugar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogosController extends Controller
{
    public function deportes(): array
    {
        return ['data' => Actividad::query()->orderBy('nombre')->orderBy('id')->get(['id', 'nombre'])];
    }

    public function lugares(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'municipio_id' => ['nullable', 'integer', 'min:1'],
            'provincia_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ]);

        $consulta = Lugar::query()->with('municipio.provincia');

        if (isset($filtros['municipio_id'])) {
            $consulta->where('id_municipio', $filtros['municipio_id']);
        }

        if (isset($filtros['provincia_id'])) {
            $consulta->whereHas('municipio', fn (Builder $municipios) => $municipios->where('id_provincia', $filtros['provincia_id']));
        }

        return LugarResource::collection($consulta->orderBy('id')->simplePaginate(20)
            ->appends(array_filter($filtros)));
    }
}

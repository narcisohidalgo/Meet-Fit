<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\GestionarInscripciones;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarActividadesRequest;
use App\Http\Requests\GuardarActividadRequest;
use App\Http\Resources\Api\V1\ActividadResource;
use App\Models\Demandada;
use App\Queries\ActividadesDisponibles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActividadesController extends Controller
{
    public function index(FiltrarActividadesRequest $request, ActividadesDisponibles $consulta): AnonymousResourceCollection
    {
        $filtros = $request->filtros();

        return ActividadResource::collection($consulta->obtener(null, $filtros)->appends($filtros));
    }

    public function show(Demandada $actividadProgramada): ActividadResource
    {
        abort_if($actividadProgramada->oculta, 404);

        return $this->recurso($actividadProgramada);
    }

    public function store(GuardarActividadRequest $request): JsonResponse
    {
        $actividad = $request->user()->demandadas()->create($request->datosActividad() + ['aforo' => Demandada::AFORO_INICIAL]);

        return $this->recurso($actividad)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.actividades.show', $actividad, absolute: false));
    }

    public function update(
        GuardarActividadRequest $request,
        Demandada $actividadProgramada,
        GestionarInscripciones $inscripciones,
    ): ActividadResource {
        $inscripciones->actualizarActividad($actividadProgramada, $request->datosActividad());

        return $this->recurso($actividadProgramada->refresh());
    }

    private function recurso(Demandada $actividad): ActividadResource
    {
        return new ActividadResource($actividad->load('actividad', 'lugar.municipio.provincia')->loadCount('confirmados'));
    }
}

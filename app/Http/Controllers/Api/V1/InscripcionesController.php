<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\GestionarInscripciones;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InscripcionResource;
use App\Models\Demandada;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class InscripcionesController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:2147483647']]);

        return InscripcionResource::collection($request->user()->participantes()->orderBy('id')->simplePaginate(20));
    }

    public function store(Request $request, Demandada $actividadProgramada, GestionarInscripciones $inscripciones): array
    {
        $estado = $inscripciones->inscribir($actividadProgramada, $request->user());

        return ['data' => ['actividad_id' => $actividadProgramada->id, 'estado' => $estado->value]];
    }

    public function destroy(Request $request, string $actividadProgramada, GestionarInscripciones $inscripciones): Response
    {
        $usuario = $request->user();
        $actividad = $usuario->participantes()->with('demandada')
            ->where('id_actdemandada', $actividadProgramada)->first()?->demandada;

        if ($actividad !== null) {
            $inscripciones->retirar($actividad, $usuario, $usuario->id);
        }

        return response()->noContent();
    }
}

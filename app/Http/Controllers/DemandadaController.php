<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarActividadRequest;
use App\Models\Actividad;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Queries\ActividadesDisponibles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DemandadaController extends Controller
{
    public function __construct(private readonly ActividadesDisponibles $actividadesDisponibles) {}

    public function crear(): View
    {
        return view('crear', [
            'actividades' => Actividad::all(),
            'lugares' => Lugar::all(),
            'provincias' => Provincia::all(),
            'municipios' => Municipio::all(),
        ]);
    }

    public function misactividades(Request $request): View
    {
        return view('misactividades', [
            'misactividades' => $request->user()->demandadas()->with(['actividad', 'lugar'])->get(),
        ]);
    }

    public function todasactividades(Request $request): View
    {
        return $this->listado($request);
    }

    public function filtro(Request $request): View
    {
        $filtros = $request->validate([
            'dia' => ['nullable', 'date_format:Y-m-d,d-m-Y'],
            'actividad_nombre' => ['nullable', 'integer'],
            'provincia_nombre' => ['nullable', 'string'],
        ]);

        return $this->listado(
            $request,
            $filtros['dia'] ?? null,
            (int) ($filtros['actividad_nombre'] ?? 0),
            $filtros['provincia_nombre'] ?? null,
        );
    }

    public function store(GuardarActividadRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $request->user()->demandadas()->create([
            'dia' => $datos['dia'] ?? null,
            'hora' => $datos['hora'] ?? null,
            'id_actividad' => $datos['actividad'],
            'id_lugar' => $datos['lugar'],
        ]);

        return redirect('/misactividades')->with('success', 'Actividad creada correctamente');
    }

    public function eliminarActividad(Request $request, string $id): RedirectResponse
    {
        $request->user()->demandadas()->findOrFail($id)->delete();

        return redirect('/misactividades')->with('success', 'Actividad eliminada correctamente');
    }

    private function listado(
        Request $request,
        ?string $dia = null,
        int $actividad = 0,
        ?string $provincia = null,
    ): View {
        return view('todasactividades', [
            'todasactividades' => $this->actividadesDisponibles->obtener($request->user(), $dia, $actividad, $provincia),
            'actividades' => Actividad::all(),
            'provincias' => Provincia::all(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\GestionarInscripciones;
use App\Http\Requests\FiltrarActividadesRequest;
use App\Http\Requests\GuardarActividadRequest;
use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Queries\ActividadesDisponibles;
use App\Support\FechaActividad;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DemandadaController extends Controller
{
    public function __construct(private readonly ActividadesDisponibles $actividadesDisponibles) {}

    public function crear(Request $request): View
    {
        return $this->formulario($request);
    }

    public function editar(Request $request, string $actividadProgramada): View
    {
        $actividad = $request->user()->demandadas()->findOrFail($actividadProgramada);

        return $this->formulario($request, $actividad);
    }

    public function misactividades(Request $request): View
    {
        return view('misactividades', [
            'misactividades' => $request->user()->demandadas()->with(['actividad', 'lugar'])->withCount(['confirmados', 'enEspera'])->orderBy('id')->simplePaginate(20),
        ]);
    }

    public function store(GuardarActividadRequest $request): RedirectResponse
    {
        $request->user()->demandadas()->create($request->datosActividad() + ['aforo' => Demandada::AFORO_INICIAL]);

        return redirect('/misactividades')->with('success', 'Actividad creada correctamente');
    }

    public function actualizar(GuardarActividadRequest $request, Demandada $actividadProgramada, GestionarInscripciones $inscripciones): RedirectResponse
    {
        $inscripciones->actualizarActividad($actividadProgramada, $request->datosActividad(), conservarSegundos: true);

        return redirect()->route('actividades.propias')->with('success', 'Actividad actualizada correctamente');
    }

    public function eliminarActividad(Request $request, string $id, GestionarInscripciones $inscripciones): RedirectResponse
    {
        $inscripciones->cancelarActividad($request->user(), $id);

        return redirect('/misactividades')->with('success', 'Actividad eliminada correctamente');
    }

    private function formulario(Request $request, ?Demandada $actividadProgramada = null): View
    {
        $anterior = $request->session()->getOldInput();
        $seleccion = static fn (string $campo, mixed $valor = null) => array_key_exists($campo, $anterior) ? $anterior[$campo] : $valor;

        $lugarId = (int) filter_var($seleccion('lugar', $actividadProgramada?->id_lugar), FILTER_VALIDATE_INT);
        $lugar = $lugarId > 0 ? Lugar::with('municipio')->find($lugarId) : null;
        $provinciaId = (int) filter_var($seleccion('provincia', $lugar?->municipio?->id_provincia), FILTER_VALIDATE_INT);
        $municipioId = (int) filter_var($seleccion('municipio', $lugar?->id_municipio), FILTER_VALIDATE_INT);
        $dia = $seleccion('dia', $actividadProgramada?->fecha);
        $hora = $seleccion('hora', $actividadProgramada?->hora);
        $aforo = $seleccion('aforo', $actividadProgramada === null ? Demandada::AFORO_INICIAL : $actividadProgramada->aforo);

        return view('crear', [
            'actividadProgramada' => $actividadProgramada,
            'actividades' => Actividad::orderBy('nombre')->get(),
            'provincias' => Provincia::orderBy('nombre')->get(),
            'municipios' => Municipio::where('id_provincia', $provinciaId)->orderBy('nombre')->get(),
            'lugares' => Lugar::where('id_municipio', $municipioId)->orderBy('nombre')->get(),
            'seleccion' => [
                'actividad' => (int) filter_var($seleccion('actividad', $actividadProgramada?->id_actividad), FILTER_VALIDATE_INT),
                'provincia' => $provinciaId,
                'municipio' => $municipioId,
                'lugar' => $lugarId,
                'dia' => is_string($dia) ? FechaActividad::normalizar($dia) : null,
                'hora' => is_string($hora) ? FechaActividad::horaMinutos($hora) : null,
                'aforo' => is_scalar($aforo) ? $aforo : '',
            ],
        ]);
    }

    public function todasactividades(FiltrarActividadesRequest $request): View
    {
        $filtros = $request->filtros();
        $actividades = $this->actividadesDisponibles->obtener($request->user(), $filtros)
            ->withPath(route('actividades.catalogo'))
            ->appends($filtros);
        $lugaresMapa = $actividades->getCollection()->pluck('lugar')->filter()->unique('id')
            ->map(function (Lugar $lugar): ?array {
                $coordenadas = $lugar->coordenadasMapa();

                return $coordenadas === null ? null : $coordenadas + ['nombre' => $lugar->nombre];
            })->filter()->values();

        return view('todasactividades', [
            'todasactividades' => $actividades,
            'lugaresMapa' => $lugaresMapa,
            'actividades' => Actividad::orderBy('nombre')->get(['id', 'nombre']),
            'provincias' => Provincia::orderBy('nombre')->distinct()->pluck('nombre'),
            'filtros' => $filtros,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GestionarInscripciones;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarPanelRequest;
use App\Http\Requests\ModerarActividadRequest;
use App\Models\Demandada;
use App\Models\ModeracionActividad;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PanelController extends Controller
{
    public function actividades(FiltrarPanelRequest $request): View
    {
        $filtros = $request->validated();

        $consulta = Demandada::with(['actividad:id,nombre', 'lugar:id,nombre', 'usuario:id,name'])
            ->withCount(['confirmados', 'enEspera']);

        if (isset($filtros['id'])) {
            $consulta->whereKey($filtros['id']);
        }

        if (isset($filtros['estado'])) {
            $consulta->where('oculta', $filtros['estado'] === 'ocultas');
        }

        return view('admin.actividades', [
            'actividades' => $consulta->latest('id')->simplePaginate(20)->appends(array_filter($filtros)),
            'filtros' => $filtros,
        ]);
    }

    public function usuarios(): View
    {
        return view('admin.usuarios', [
            'usuarios' => User::select(['id', 'name', 'es_administrador', 'created_at'])
                ->latest('id')->simplePaginate(20),
        ]);
    }

    public function historial(): View
    {
        return view('admin.historial', [
            'historial' => ModeracionActividad::latest('id')->simplePaginate(20),
        ]);
    }

    public function confirmar(Demandada $actividadProgramada): View
    {
        $accion = $actividadProgramada->oculta ? 'restaurar' : 'ocultar';

        return view('admin.confirmar', [
            'actividad' => $actividadProgramada->load('actividad:id,nombre'),
            'accion' => $accion,
            'motivos' => ModeracionActividad::MOTIVOS[$accion],
        ]);
    }

    public function moderar(
        ModerarActividadRequest $request,
        Demandada $actividadProgramada,
        GestionarInscripciones $inscripciones,
    ): RedirectResponse {
        $cambio = $inscripciones->moderarActividad(
            $actividadProgramada,
            $request->user(),
            $request->validated('accion') === 'ocultar',
            $request->validated('motivo'),
        );

        return redirect()->route('admin.actividades')->with('success', $cambio
            ? 'Se actualizó la visibilidad de la actividad.'
            : 'La actividad ya estaba en el estado solicitado.');
    }
}

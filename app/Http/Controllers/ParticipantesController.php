<?php

namespace App\Http\Controllers;

use App\Actions\InscribirUsuario;
use App\Models\Demandada;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParticipantesController extends Controller
{
    public function mostrarActividadesUsuario(Request $request): View
    {
        $usuario = $request->user();

        return view('actividades_usuario', [
            'usuario' => $usuario,
            'actividades' => $usuario->participantes()->with(['demandada.actividad', 'demandada.lugar'])->get(),
        ]);
    }

    public function nombreParticipantes(string $id): View
    {
        return view('participantes', $this->datosParticipantes($id));
    }

    public function obtenerParticipantes(string $id): JsonResponse
    {
        return response()->json($this->datosParticipantes($id));
    }

    public function unirseActividad(Request $request, string $id, InscribirUsuario $inscribirUsuario): RedirectResponse
    {
        $inscribirUsuario->ejecutar(Demandada::findOrFail($id), $request->user());

        return redirect('/todasactividades')->with('success', 'Te has unido correctamente');
    }

    private function datosParticipantes(string $id): array
    {
        $actividad = Demandada::with(['actividad', 'participantes.usuarios'])->findOrFail($id);

        return [
            'actividad' => $actividad->actividad,
            'participantes' => $actividad->participantes
                ->pluck('usuarios.name')
                ->filter(fn (?string $nombre) => $nombre !== null)
                ->values()
                ->all(),
        ];
    }
}

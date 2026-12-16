<?php

namespace App\Http\Controllers;

use App\Actions\GestionarInscripciones;
use App\Enums\EstadoInscripcion;
use App\Models\Demandada;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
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
            'actividades' => $usuario->participantes()->with(['demandada.actividad', 'demandada.lugar'])->orderBy('id')->simplePaginate(20),
        ]);
    }

    public function nombreParticipantes(Request $request, string $id): View
    {
        return view('participantes', $this->datosParticipantes($id, $request->user()));
    }

    public function obtenerParticipantes(Request $request, string $id): JsonResponse
    {
        return response()->json($this->datosParticipantes($id, $request->user()));
    }

    public function unirseActividad(Request $request, string $id, GestionarInscripciones $inscripciones): RedirectResponse
    {
        $estado = $inscripciones->inscribir(Demandada::findOrFail($id), $request->user());
        $mensaje = $estado === EstadoInscripcion::Confirmada
            ? 'Te has unido correctamente'
            : 'Aforo completo. Estás en la lista de espera.';

        return redirect('/todasactividades')->with('success', $mensaje);
    }

    public function cancelar(Request $request, string $id, GestionarInscripciones $inscripciones): RedirectResponse
    {
        $usuario = $request->user();
        $inscripciones->retirar(Demandada::findOrFail($id), $usuario, $usuario->id);

        return redirect()->route('usuario.actividades')->with('success', 'Se canceló tu inscripción.');
    }

    public function gestionar(Request $request, string $id): View
    {
        $actividad = $request->user()->demandadas()
            ->with(['actividad', 'confirmados.usuarios', 'enEspera' => fn ($inscripciones) => $inscripciones->with('usuarios')->orderBy('id'),
            ])
            ->findOrFail($id);

        return view('gestionar_participantes', ['actividad' => $actividad]);
    }

    public function retirarParticipante(Request $request, string $id, string $usuarioId, GestionarInscripciones $inscripciones): RedirectResponse
    {
        $organizador = $request->user();
        $actividad = $organizador->demandadas()->findOrFail($id);
        $inscripciones->retirar($actividad, $organizador, (int) $usuarioId);

        return redirect()->route('actividades.participantes', $id)->with('success', 'Se retiró la inscripción.');
    }

    private function datosParticipantes(string $id, User $usuario): array
    {
        $actividad = Demandada::with(['actividad', 'confirmados.usuarios'])
            ->where(function (Builder $consulta) use ($usuario): void {
                $consulta->where('id_users', $usuario->id)
                    ->orWhereHas('confirmados', fn (Builder $inscripciones) => $inscripciones->where('id_users', $usuario->id)
                    );
            })
            ->findOrFail($id);

        return [
            'actividad' => $actividad->actividad,
            'participantes' => $actividad->confirmados
                ->pluck('usuarios.name')
                ->filter(fn (?string $nombre) => $nombre !== null)
                ->values()
                ->all(),
        ];
    }
}

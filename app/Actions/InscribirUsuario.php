<?php

namespace App\Actions;

use App\Mail\UnirseActividad;
use App\Models\Demandada;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class InscribirUsuario
{
    public function ejecutar(Demandada $actividad, User $usuario): void
    {
        $inscripcion = $actividad->participantes()->firstOrCreate(['id_users' => $usuario->id]);

        if ($inscripcion->wasRecentlyCreated) {
            Mail::to($usuario->email)->send(new UnirseActividad($usuario, $actividad->actividad->nombre));
        }
    }
}

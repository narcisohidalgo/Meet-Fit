<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPerfilRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PerfilUsuarioController extends Controller
{
    public function mostrarPerfil(Request $request): View
    {
        return view('perfil', ['usuario' => $request->user()]);
    }

    public function modificarPerfil(ActualizarPerfilRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        $datos = $request->validated();

        $usuario->name = $datos['nombre'];

        if (isset($datos['new_password'])) {
            $usuario->cambiarContrasena($datos['new_password']);
            $request->session()->regenerate();
        } else {
            $usuario->save();
        }

        return back()->with('success', 'Perfil actualizado exitosamente.');
    }
}

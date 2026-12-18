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

        if (isset($datos['nombre'])) {
            $usuario->name = $datos['nombre'];
        }

        if (array_key_exists('apellidos', $datos)) {
            $usuario->apellidos = $datos['apellidos'];
        }

        if (isset($datos['new_password'])) {
            $usuario->cambiarContrasena($datos['new_password']);
            $request->session()->regenerate();
        } else {
            $usuario->save();
        }

        return redirect()->route('perfil')->with('success', 'Perfil actualizado exitosamente.');
    }
}

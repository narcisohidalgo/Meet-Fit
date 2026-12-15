<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ActualizarPerfilRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'seccion' => ['sometimes', 'in:datos,contrasena'],
            'nombre' => ['required_without:new_password', 'required_if:seccion,datos', 'nullable', 'string', 'max:191'],
            'apellidos' => ['sometimes', 'nullable', 'string', 'max:191'],
            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'email' => ['prohibited'],
            'tipo' => ['prohibited'],
            'es_administrador' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'current_password' => ['required', 'current_password:web'],
            'new_password' => ['required_if:seccion,contrasena', 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
        ];
    }
}

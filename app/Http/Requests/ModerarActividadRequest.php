<?php

namespace App\Http\Requests;

use App\Models\ModeracionActividad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerarActividadRequest extends FormRequest
{
    public function rules(): array
    {
        $accion = $this->input('accion');
        $motivos = is_string($accion) ? (ModeracionActividad::MOTIVOS[$accion] ?? []) : [];

        return [
            'accion' => ['required', 'string', Rule::in(array_keys(ModeracionActividad::MOTIVOS))],
            'motivo' => ['required', 'string', Rule::in(array_keys($motivos))],
            'current_password' => ['bail', 'required', 'string', 'max:1024', 'current_password:web'],
        ];
    }

    public function messages(): array
    {
        return [
            'accion.*' => 'Selecciona una acción de moderación válida.',
            'motivo.*' => 'Selecciona un motivo válido para la acción.',
            'current_password.*' => 'Confirma la operación con la contraseña actual.',
        ];
    }
}

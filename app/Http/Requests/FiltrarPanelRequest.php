<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarPanelRequest extends FormRequest
{
    protected $redirectRoute = 'admin.actividades';

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:publicadas,ocultas'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.*' => 'Indica un identificador de actividad válido.',
            'estado.*' => 'Selecciona un estado de publicación válido.',
        ];
    }
}

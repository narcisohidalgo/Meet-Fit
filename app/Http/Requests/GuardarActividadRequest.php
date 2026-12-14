<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarActividadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dia' => ['nullable', 'date_format:Y-m-d,d-m-Y'],
            'hora' => ['nullable', 'string', 'max:255'],
            'actividad' => ['required', 'integer', 'exists:actividad,id'],
            'lugar' => ['required', 'integer', 'exists:lugar,id'],
        ];
    }
}

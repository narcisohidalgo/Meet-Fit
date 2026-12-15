<?php

namespace App\Http\Requests;

use App\Support\FechaActividad;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarActividadesRequest extends FormRequest
{
    protected $redirectRoute = 'actividades.catalogo';

    public function rules(): array
    {
        $fechaIso = ['bail', 'nullable', 'date_format:Y-m-d', 'regex:/^[1-9][0-9]{3}-/'];

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'dia' => ['bail', 'nullable', 'string', function (string $campo, string $valor, Closure $fallar): void {
                if (FechaActividad::normalizar($valor) === null) {
                    $fallar('Indica un día válido.');
                }
            }],
            'desde' => $fechaIso,
            'hasta' => [...$fechaIso, Rule::when($this->filled('desde'), 'after_or_equal:desde')],
            'actividad_nombre' => ['nullable', 'integer', 'min:0'],
            'provincia_nombre' => ['nullable', 'string', 'max:191'],
            'con_plazas' => ['nullable', Rule::in(['1'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.*' => 'Escribe un texto de hasta 100 caracteres.',
            'dia.string' => 'Indica un día válido.',
            'desde.*' => 'Indica una fecha inicial válida.',
            'hasta.date_format' => 'Indica una fecha final válida.',
            'hasta.regex' => 'Indica una fecha final válida.',
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            'actividad_nombre.*' => 'Selecciona un deporte válido.',
            'provincia_nombre.*' => 'Selecciona una provincia válida.',
            'con_plazas.in' => 'Selecciona una opción de plazas válida.',
            'page.*' => 'Indica una página válida.',
        ];
    }

    public function filtros(): array
    {
        $filtros = array_filter($this->safe()->except('page'), fn (mixed $valor): bool => $valor !== null);

        if (isset($filtros['dia'])) {
            $filtros['dia'] = FechaActividad::normalizar($filtros['dia']);
        }

        if (isset($filtros['actividad_nombre'])) {
            $filtros['actividad_nombre'] = (int) $filtros['actividad_nombre'];

            if ($filtros['actividad_nombre'] === 0) {
                unset($filtros['actividad_nombre']);
            }
        }

        return $filtros;
    }
}

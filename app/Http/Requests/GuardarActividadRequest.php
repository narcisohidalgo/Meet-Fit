<?php

namespace App\Http\Requests;

use App\Models\Lugar;
use App\Support\FechaActividad;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GuardarActividadRequest extends FormRequest
{
    public function authorize(): Response
    {
        $actividad = $this->route('actividadProgramada');

        return $actividad === null || (string) $actividad->id_users === (string) $this->user()->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function rules(): array
    {
        return [
            'dia' => ['bail', 'required', 'string', function (string $campo, string $valor, Closure $fallar): void {
                if (FechaActividad::normalizar($valor) === null) {
                    $fallar('Indica una fecha válida.');
                }
            }],
            'hora' => ['required', $this->is('api/v1/*') ? 'date_format:H:i,H:i:s' : 'date_format:H:i'],
            'actividad' => ['required', 'integer', 'exists:actividad,id'],
            'provincia' => ['nullable', 'integer', 'exists:provincia,id'],
            'municipio' => ['nullable', 'integer', 'exists:municipio,id'],
            'lugar' => ['required', 'integer', 'exists:lugar,id'],
            'aforo' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'id_users' => ['prohibited'],
            'oculta' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['lugar', 'municipio', 'provincia'])
                    || (! $this->filled('municipio') && ! $this->filled('provincia'))) {
                    return;
                }

                $lugar = Lugar::with('municipio')->find($this->integer('lugar'));
                if ($lugar === null
                    || ($this->filled('municipio') && $lugar->id_municipio !== $this->integer('municipio'))
                    || ($this->filled('provincia') && $lugar->municipio?->id_provincia !== $this->integer('provincia'))) {
                    $validator->errors()->add('lugar', 'El lugar debe pertenecer al municipio y la provincia seleccionados.');
                }
            },
        ];
    }

    public function datosActividad(): array
    {
        $datos = $this->validated();

        return [
            'dia' => $datos['dia'],
            'hora' => $datos['hora'],
            'id_actividad' => $datos['actividad'],
            'id_lugar' => $datos['lugar'],
        ] + (isset($datos['aforo']) ? ['aforo' => (int) $datos['aforo']] : []);
    }
}

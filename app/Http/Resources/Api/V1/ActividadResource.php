<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActividadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->fecha,
            'hora' => $this->hora,
            'deporte' => $this->actividad->only(['id', 'nombre']),
            'lugar' => new LugarResource($this->lugar),
            'aforo' => $this->aforo,
            'plazas_disponibles' => $this->aforo === null ? null : max(0, $this->aforo - $this->confirmados_count),
        ];
    }
}

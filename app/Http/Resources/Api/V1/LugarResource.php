<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LugarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'municipio' => $this->municipio->only(['id', 'nombre']),
            'provincia' => $this->municipio->provincia->only(['id', 'nombre']),
        ];
    }
}

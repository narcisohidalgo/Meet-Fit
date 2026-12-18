<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lugar extends Model
{
    use HasFactory;

    protected $table = 'lugar';

    protected $primaryKey = 'id';

    protected $fillable = [
        'nombre',
        'latitud',
        'longitud',
        'tipo',
        'id_municipio',
    ];

    /** @return array{lat: float, lng: float}|null */
    public function coordenadasMapa(): ?array
    {
        if (! is_numeric($this->latitud) || ! is_numeric($this->longitud)) {
            return null;
        }

        $latitud = (float) $this->latitud;
        $longitud = (float) $this->longitud;

        if (! is_finite($latitud) || ! is_finite($longitud) || abs($latitud) > 85.05112878 || abs($longitud) > 180) {
            return null;
        }

        return ['lat' => $latitud, 'lng' => $longitud];
    }

    public function municipio()
    {
        // Relacion de muchos a uno
        return $this->belongsTo(Municipio::class, 'id_municipio', 'id');
    }

    public function demandadas()
    {
        // Relacion de muchos a uno
        return $this->hasMany(Demandada::class, 'id_lugar', 'id');
    }

    public function actividades_lugares()
    {
        // Relacion de muchos a uno
        return $this->hasMany(ActividadLugar::class, 'id_lugar', 'id');
    }
}

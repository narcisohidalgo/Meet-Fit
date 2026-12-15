<?php

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Support\FechaActividad;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Demandada extends Model
{
    public const AFORO_INICIAL = 20;

    use HasFactory;

    protected $table = 'actdemandada';

    protected $primaryKey = 'id';

    protected $fillable = [
        'hora',
        'dia',
        'id_actividad',
        'id_users',
        'id_lugar',
        'aforo',
    ];

    protected $hidden = ['fecha'];

    protected $casts = ['aforo' => 'integer', 'oculta' => 'boolean'];

    protected function dia(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => ['dia' => $value, 'fecha' => FechaActividad::normalizar($value)],
        );
    }

    public function actividad()
    {
        // Relacion uno a muchos
        return $this->belongsTo(Actividad::class, 'id_actividad', 'id');
    }

    public function usuario()
    {
        // Relacion uno a muchos
        return $this->belongsTo(User::class, 'id_users', 'id');
    }

    public function lugar()
    {
        // Relacion uno a muchos
        return $this->belongsTo(Lugar::class, 'id_lugar', 'id');
    }

    public function participantes(): HasMany
    {
        // Relacion uno a muchos
        return $this->hasMany(Participante::class, 'id_actdemandada', 'id');
    }

    public function confirmados(): HasMany
    {
        return $this->participantes()->where('estado', EstadoInscripcion::Confirmada);
    }

    public function enEspera(): HasMany
    {
        return $this->participantes()->where('estado', EstadoInscripcion::EnEspera);
    }
}

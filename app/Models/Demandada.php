<?php

namespace App\Models;

use App\Support\FechaActividad;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demandada extends Model
{
    use HasFactory;
    protected $table='actdemandada';
    protected $primaryKey='id';

    protected $fillable = [
        'hora',
        'dia',
        'id_actividad',
        'id_users',
        'id_lugar',
    ];

    protected $hidden = ['fecha'];

    protected function dia(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => ['dia' => $value, 'fecha' => FechaActividad::normalizar($value)],
        );
    }

    public function actividad()
    {
        //Relacion uno a muchos
        return $this->belongsTo(Actividad::class, 'id_actividad', 'id');
    }

    public function usuario()
    {
        //Relacion uno a muchos
        return $this->belongsTo(User::class, 'id_users', 'id');
    }

    public function lugar()
    {
        //Relacion uno a muchos
        return $this->belongsTo(Lugar::class, 'id_lugar', 'id');
    }

    public function participantes()
    {
        //Relacion uno a muchos
        return $this->hasMany(Participante::class, 'id_actdemandada', 'id');
    }
}

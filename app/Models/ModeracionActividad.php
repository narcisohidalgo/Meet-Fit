<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModeracionActividad extends Model
{
    public const UPDATED_AT = null;

    public const MOTIVOS = [
        'ocultar' => [
            'contenido_inadecuado' => 'Contenido inadecuado',
            'datos_incorrectos' => 'Datos incorrectos',
            'actividad_duplicada' => 'Actividad duplicada',
        ],
        'restaurar' => [
            'revision_completada' => 'Revisión completada',
            'ocultacion_erronea' => 'Ocultación por error',
        ],
    ];

    protected $table = 'moderaciones_actividad';

    protected $fillable = ['administrador_id', 'actividad_id', 'oculta', 'motivo'];

    protected $casts = ['oculta' => 'boolean'];

    public function motivoDescripcion(): string
    {
        return self::MOTIVOS[$this->oculta ? 'ocultar' : 'restaurar'][$this->motivo] ?? $this->motivo;
    }
}

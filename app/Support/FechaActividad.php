<?php

namespace App\Support;

use DateTimeImmutable;

final class FechaActividad
{
    public static function horario(?string $dia, ?string $hora): string
    {
        $fecha = self::normalizar($dia);
        $fechaVisible = $fecha ? implode('/', array_reverse(explode('-', $fecha))) : 'Fecha sin determinar';
        $horaVisible = self::horaMinutos($hora) ?? 'Hora sin determinar';

        return $fechaVisible.' · '.$horaVisible;
    }

    public static function horaMinutos(?string $hora): ?string
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $hora ?? '')
            ? substr($hora, 0, 5)
            : null;
    }

    public static function normalizar(?string $valor): ?string
    {
        if ($valor === null || str_contains($valor, chr(0))) {
            return null;
        }

        $valor = trim($valor);

        foreach (['Y-m-d', 'd-m-Y'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat('!'.$formato, $valor);

            if ($fecha && $fecha->format($formato) === $valor && (int) $fecha->format('Y') >= 1000) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }
}

<?php

namespace App\Support;

use DateTimeImmutable;

final class FechaActividad
{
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

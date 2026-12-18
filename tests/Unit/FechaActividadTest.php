<?php

namespace Tests\Unit;

use App\Support\FechaActividad;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FechaActividad::class)]
class FechaActividadTest extends TestCase
{
    #[DataProvider('fechas')]
    public function test_normaliza_solo_fechas_reales_en_los_formatos_admitidos(?string $entrada, ?string $esperada): void
    {
        $this->assertSame($esperada, FechaActividad::normalizar($entrada));
    }

    public static function fechas(): array
    {
        return [
            'fecha histórica bisiesta' => ['29-02-2024', '2024-02-29'],
            'fecha ISO con espacios' => ['  2026-12-15  ', '2026-12-15'],
            'año mínimo admitido' => ['1000-01-01', '1000-01-01'],
            'fuera del rango histórico' => ['0999-12-31', null],
            'siglo que no es bisiesto' => ['1900-02-29', null],
            'desbordamiento de mes' => ['31-04-2026', null],
            'sin relleno' => ['1-4-2026', null],
            'fecha y hora ISO' => ['2026-12-15T10:00:00Z', null],
            'carácter nulo' => ["2026-12-15\0", null],
            'valor ausente' => [null, null],
        ];
    }
}
